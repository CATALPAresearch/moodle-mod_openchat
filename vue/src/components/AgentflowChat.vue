<template>
  <div id="container" class="content" role="main">
    <div class="chat-header mb-3 w100">
      <h3 class="d-flex justify-content-betweenx xalign-items-center mb-3">
        <span id="chat-title">Agenten-Chat</span>
        <button v-if="$store.getters.canEdit" @click="$store.commit('toggleShowSettings', 1)"
          class="btn btn-link settings-icon-button" aria-controls="settings-panel"
          :aria-expanded="$store.getters.showSettings.toString()"
          aria-label="Einstellungen öffnen oder schließen" title="Einstellungen" style="margin-top: 0px">
          <font-awesome-icon class="settings-icon" icon="cog" aria-hidden="true" />
        </button>
      </h3>
      <div id="intro">
        {{ $store.getters.getPluginSettings.intro }}
      </div>
      <ChatSettings v-if="$store.getters.showSettings" :documents="[]" />
    </div>

    <ChatUI :messages="messages" @requestChatResponse="requestAgentflow" aria-labelledby="chat-title" />
  </div>
</template>

<script lang="ts">
import Vue from "vue";
import ChatSettings from "./ChatSettings.vue";
import ChatUI from "./ChatUI.vue";
import Communication from "../classes/communication";

/** The recipient whose text the chat shows (mod_openchat\local\agentflow::OUTPUT_CHAT). */
const CHAT_RECIPIENT = "chat";

/**
 * Chat with the AgentFlow flow chosen in the activity settings.
 *
 * The answer is streamed by agentflow_stream.php as NDJSON: a "feld" line whenever an output field
 * of the flow is ready (with the recipient's text so far), then "ende" with the full answer, or
 * "fehler". The conversation history lives in AgentFlow's log, per user and activity.
 */
export default Vue.extend({
  name: "AgentflowChat",
  components: { ChatSettings, ChatUI },
  data() {
    return {
      messages: [],
      messageId: 0,
    };
  },
  methods: {
    getNextMessageId: function () {
      this.messageId++;
      return this.messageId;
    },

    chatText: function (empfaenger) {
      const recipient = empfaenger && empfaenger[CHAT_RECIPIENT];
      return recipient ? recipient.text || "" : "";
    },

    requestAgentflow: async function (message) {
      if (this.$store.getters.getChatModus !== "agentflow-chat" || !message) {
        return;
      }
      const cmid = this.$store.getters.getCMID;
      const newMessage = { author: "user", message: message, id: this.getNextMessageId() };
      this.messages.push(newMessage);
      Communication.webservice("triggerEvent", {
        cmid: cmid, action: "agent_request", value: JSON.stringify(newMessage),
      });

      const response = { author: "bot", message: "", id: this.getNextMessageId(), isLoading: true, isError: false };
      this.messages.push(response);

      const body = new URLSearchParams();
      body.append("cmid", cmid);
      body.append("sesskey", M.cfg.sesskey);
      body.append("message", message);
      try {
        const reply = await fetch(M.cfg.wwwroot + "/mod/openchat/agentflow_stream.php", {
          method: "POST", body: body, credentials: "same-origin",
        });
        if (!reply.ok || !reply.body) {
          throw new Error("HTTP " + reply.status);
        }
        const reader = reply.body.getReader();
        const decoder = new TextDecoder();
        let buffer = "";
        for (;;) {
          const { done, value } = await reader.read();
          if (done) {
            break;
          }
          buffer += decoder.decode(value, { stream: true });
          let newline;
          while ((newline = buffer.indexOf("\n")) >= 0) {
            const line = buffer.slice(0, newline).trim();
            buffer = buffer.slice(newline + 1);
            if (line) {
              this.handleLine(JSON.parse(line), response);
            }
          }
        }
        if (buffer.trim()) {
          this.handleLine(JSON.parse(buffer.trim()), response);
        }
        if (!response.isError) {
          Communication.webservice("triggerEvent", {
            cmid: cmid, action: "agent_response", value: JSON.stringify(response),
          });
        }
      } catch (error) {
        console.error("@AgentflowChat: request failed", error);
        response.isError = true;
        response.message = (error && error.message) || "Error: Unable to get a response.";
      } finally {
        response.isLoading = false;
      }
    },

    handleLine: function (line, response) {
      if (line.art === "feld" && line.empfaenger === CHAT_RECIPIENT) {
        response.message = line.text || response.message;
      } else if (line.art === "ende") {
        response.message = this.chatText(line.empfaenger) || response.message;
        if (!response.message && line.vetoed) {
          response.message = line.veto_reason || "";
        }
      } else if (line.art === "fehler") {
        response.isError = true;
        response.message = line.detail || "Error";
        if (line.errorcode === "aipolicynotaccepted") {
          // Moodle only shows its AI policy inside its own placements, so link to our policy page.
          const url = M.cfg.wwwroot + "/mod/openchat/ai_policy.php?cmid=" + this.$store.getters.getCMID;
          response.message += " [" + url + "](" + url + ")";
        }
      }
    },
  },
});
</script>

<style scoped>
.content {
  border: none;
  max-width: 830px;
  margin: 0 auto;
}
</style>
