<template>
  <div id="container" class="content" role="main">
    <div class="chat-header mb-3 w100">
      <h3 class="d-flex justify-content-betweenx xalign-items-center mb-3">
        <span id="chat-title">LLM-Chat</span>
        <button
          v-if="$store.getters.canEdit"
          @click="$store.commit('toggleShowSettings', 1)"
          class="btn btn-link settings-icon-button"
          aria-controls="settings-panel"
          :aria-expanded="$store.getters.showSettings.toString()"
          aria-label="Einstellungen öffnen oder schließen"
          title="Einstellungen"
          style="margin-top: 0px"
        >
          <font-awesome-icon
            class="settings-icon"
            icon="cog"
            aria-hidden="true"
          />
        </button>
      </h3>
      <div id="intro">
        {{ $store.getters.getPluginSettings.intro }}
      </div>
      <RAGChatSettings v-if="$store.getters.showSettings" :documents="[]" />
    </div>

    <ChatUI :messages="messages" @requestChatResponse="requestServerChat" />
  </div>
</template>

<script lang="ts">
import Vue from "vue";
import { mapGetters } from "vuex";
import RAGChatSettings from "./ChatSettings.vue";
import ChatUI from "./ChatUI.vue";
import Communication from "../classes/communication";

export default Vue.extend({
  name: "LLMChat",
  components: {
    RAGChatSettings: RAGChatSettings,
    ChatUI: ChatUI,
  },
  props: {
    show_setting: Boolean,
  },
  data() {
    return {
      messages: [],
      messageId: 0,
    };
  },
  mounted: function () {},
  methods: {
    getNextMessageId: function () {
      this.messageId++;
      return this.messageId;
    },

    requestServerChat: async function (message) {
      let _this = this;
      if (this.$store.getters.getChatModus !== "llm-chat") {
        console.error(
          "@LLMChat: llm-chat not selected as modus: " +
            this.$store.getters.getChatModus
        );
        return;
      }
      if (message == null || message.length == 0) {
        console.error("@LLMChat: Received empty message for LLM request");
        return;
      }
      // Earlier messages give the model the context of the conversation.
      const history = this.messages
        .filter((m) => m.message && !m.isError)
        .map((m) => ({ author: m.author, message: m.message }));

      let new_message = {
        author: "user",
        message: message,
        id: this.getNextMessageId(),
      };
      this.messages.push(new_message);
      Communication.webservice("triggerEvent", {
        cmid: _this.$store.getters.getCMID,
        action: "llm_request",
        value: JSON.stringify(new_message),
      });

      let response_message = {
        author: "bot",
        message: "",
        id: this.getNextMessageId(),
        isLoading: true,
      };
      this.messages.push(response_message);

      try {
        const response = await Communication.webservice("llm_request", {
          cmid: _this.$store.getters.getCMID,
          prompt: message,
          history: JSON.stringify(history),
        });
        response_message.message = response.content;
        Communication.webservice("triggerEvent", {
          cmid: _this.$store.getters.getCMID,
          action: "llm_response",
          value: JSON.stringify(response_message),
        });
      } catch (error) {
        console.error("@LLMChat: LLM request failed", error);
        response_message.isError = true;
        response_message.message = error.message || "Error: Unable to get a response.";
        if (error.errorcode === "aipolicynotaccepted") {
          // Moodle only shows its AI policy inside its own placements, so link to our policy page.
          const url = M.cfg.wwwroot + "/mod/openchat/ai_policy.php?cmid=" + _this.$store.getters.getCMID;
          response_message.message += " [" + url + "](" + url + ")";
        }
      } finally {
        response_message.isLoading = false;
      }
    },
  },
  computed: {
    ...mapGetters({
      pluginSettings: "getPluginSettings",
      pageinstanceid: "getPageInstanceId",
      coursemoduleid: "getCourseModuleId",
    }),
  },
});
</script>

<style scoped>
.content {
  border: none;
  max-width: 830px;
  margin: 0 auto;
}

.menu {
  display: block;
  width: 500px;
}

#chat input {
  font-size: 1.1em;
  padding: 2px;
  margin-right: 2px;
}

#chat .chat-input {
  margin-top: 30px;
  padding-top: 10px;
  border-top: #222222 1px solid;
}

#chat .chat-message {
  display: block;
  padding: 8px 10px;
  font-size: 1.1em;
  margin-bottom: 5px;
  width: 300px;
  border-radius: 2% 2%;
  border: solid 1px #555;
}

.settings-icon {
  font-size: 1.5em;
  color: #555;
  cursor: pointer;
}

.settings-icon:hover {
  color: #004c97;
}
</style>
