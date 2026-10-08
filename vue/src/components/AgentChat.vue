<template>
    <div id="container" class="content" role="main">
        <div class="chat-header mb-3 w100">
            <h3 class="d-flex justify-content-betweenx xalign-items-center mb-3">
                <span id="chat-title">Agent-Chat</span>
                <button v-if="$store.getters.canEdit" @click="$store.commit('toggleShowSettings', 1)" class="btn btn-link settings-icon-button"
                    aria-controls="settings-panel" :aria-expanded="$store.getters.showSettings.toString()"
                    aria-label="Einstellungen öffnen oder schließen" title="Einstellungen" style="margin-top:0px;">
                    <font-awesome-icon class="settings-icon" icon="cog" aria-hidden="true" />
                </button>
            </h3>
            <div id="intro">
                {{ $store.getters.getPluginSettings.intro }}
            </div>
            <ChatSettings v-if="$store.getters.showSettings" :documents="[]" />
        </div>

        <button v-if="!chatStarted && !is_loading" @click="startChat" class="btn btn-primary start-btn">
            Start Chat
        </button>
        <ChatUI v-if="chatStarted || messages.length > 0" :messages="messages" @requestChatResponse="requestAgentChat" aria-labelledby="chat-title" />
        <div v-if="complete" class="alert alert-info" role="status">
            Das Interview ist abgeschlossen. / The interview is complete.
        </div>
    </div>
</template>

<script lang="ts">
import Vue from "vue";
import ChatSettings from "./ChatSettings.vue";
import ChatUI from "./ChatUI.vue";
import Communication from "../classes/communication";


export default Vue.extend({
    name: "AgentChat",
    components: {
        ChatSettings: ChatSettings,
        ChatUI: ChatUI
    },
    data() {
        return {
            messages: [],
            messageId: 0,
            is_loading: true,
            chatStarted: false,
            complete: false,
        };
    },

    mounted: function () {
        this.restoreConversation();
    },

    methods: {
        getNextMessageId: function () {
            this.messageId++;
            return this.messageId;
        },

        // The SRL agent keeps the interview, so a returning user continues where they left off.
        restoreConversation: async function () {
            try {
                const history = await Communication.webservice("agent_history", {
                    cmid: this.$store.getters.getCMID,
                });
                for (const m of history.messages) {
                    this.messages.push({ author: m.author, message: m.message, id: this.getNextMessageId() });
                }
                this.chatStarted = this.messages.length > 0;
            } catch (error) {
                console.error("@AgentChat: could not restore the conversation", error);
            }
            this.is_loading = false;
        },

        startChat: async function () {
            this.is_loading = true;
            const response_message = { author: "bot", message: "", id: this.getNextMessageId() };
            this.messages.push(response_message);
            try {
                const response = await Communication.webservice("agent_start", {
                    cmid: this.$store.getters.getCMID,
                });
                response_message.message = response.message;
                this.complete = response.complete;
                this.chatStarted = true;
            } catch (error) {
                console.error("@AgentChat: could not start the conversation", error);
                response_message.message = error.message || "Error: Unable to start the conversation.";
            }
            this.is_loading = false;
        },

        requestAgentChat: async function (message) {
            if (this.$store.getters.getChatModus !== 'agent-chat' || this.complete) {
                return;
            }

            const new_message = { author: "user", message: message, id: this.getNextMessageId() };
            this.messages.push(new_message);
            Communication.webservice("triggerEvent", {
                cmid: this.$store.getters.getCMID,
                action: "agent_request",
                value: JSON.stringify(new_message),
            });

            const response_message = { author: "bot", message: "", id: this.getNextMessageId() };
            this.messages.push(response_message);
            try {
                const response = await Communication.webservice("agent_reply", {
                    cmid: this.$store.getters.getCMID,
                    message: message,
                });
                response_message.message = response.message;
                this.complete = response.complete;
                Communication.webservice("triggerEvent", {
                    cmid: this.$store.getters.getCMID,
                    action: "agent_response",
                    value: JSON.stringify(response_message),
                });
            } catch (error) {
                console.error("@AgentChat: sending the message failed", error);
                response_message.message = error.message || "Error: Unable to get a response.";
            }
        },
    },
});
</script>



<style scoped>
.sr-only {
    position: absolute;
    left: -9999px;
    width: 1px;
    height: 1px;
    overflow: hidden;
}

.chat-widget {
    max-width: 400px;
    margin: auto;
    font-family: Arial, sans-serif;
}


.chat-container {
    border: 1px solid #ccc;
    padding: 10px;
    border-radius: 5px;
    background: #f9f9f9;
}

.messages {
    max-height: 300px;
    overflow-y: auto;
    padding: 10px;
    display: flex;
    flex-direction: column;
}

.user-message {
    align-self: flex-end;
    background-color: #007bff;
    color: white;
    padding: 8px;
    border-radius: 10px;
    margin: 5px;
}

.server-message {
    align-self: flex-start;
    background-color: #e0e0e0;
    padding: 8px;
    border-radius: 10px;
    margin: 5px;
}

.chat-input {
    display: flex;
    margin-top: 10px;
}

.chat-input input {
    flex-grow: 1;
    padding: 8px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

.chat-input button {
    padding: 8px 15px;
    margin-left: 5px;
    border: none;
    background-color: #28a745;
    color: white;
    cursor: pointer;
}
</style>
