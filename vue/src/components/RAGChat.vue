<template>
    <div id="container" class="content" role="main">
      <div class="chat-header mb-3 w100">
        <h3 class="d-flex justify-content-betweenx xalign-items-center mb-3">
          <span id="chat-title">Dokumenten-Chat</span>
          <button
            v-if="$store.getters.canEdit"
            @click="$store.commit('toggleShowSettings', 1)"
            class="btn btn-link settings-icon-button"
            aria-controls="settings-panel"
            :aria-expanded="$store.getters.showSettings.toString()"
            aria-label="Einstellungen öffnen oder schließen"
            title="Einstellungen"
            style="margin-top:0px;"
          >
            <font-awesome-icon class="settings-icon" icon="cog" aria-hidden="true"/>
          </button>
        </h3>
        <div id="intro">
            {{  $store.getters.getPluginSettings.intro }}
        </div> 
        <div id="settings-panel" v-if="$store.getters.showSettings">
          <RAGChatSettings :documents="documents" />
        </div>
      </div>
  
      <ChatUI
        :messages="messages"
        @requestChatResponse="requestDocumentChat"
        aria-labelledby="chat-title"
      />
    </div>
  </template>
  

<script lang="ts">
import Vue from "vue";
import { mapGetters } from 'vuex'
import RAGChatSettings from "./ChatSettings.vue";
import ChatUI from "./ChatUI.vue";
import Communication from "../classes/communication";

export default Vue.extend({
    name: "RAGChat",
    components: {
        RAGChatSettings: RAGChatSettings,
        ChatUI: ChatUI
    },
    data() {
        return {
            messages: [],
            messageId: 0,
            documents: [],
            document_index: [],
            document_filter: [],
            error_msg: '',
        };
    },
    mounted: function () { },
    methods: {
        ...mapGetters({
            //rag_webservice_host: 'getRAGWebserviceHost',
            //pluginSettings: 'getPluginSettings',
        }),
        getNextMessageId: function(){
            this.messageId++;
            return this.messageId;
        },
        requestDocumentChat: async function (message) {
            if(this.$store.getters.getChatModus !== 'document-chat'){
                return;
            }
            let _this = this;
            let new_message = { author: "user", message: message, id: this.getNextMessageId() };
            this.messages.push(new_message);
            Communication.webservice("triggerEvent", {
                cmid: _this.$store.getters.getCMID,
                action: "rag_request",
                value: JSON.stringify(new_message),
            });
            let response_message = { author: "bot", message: "", id: this.getNextMessageId() };
            this.messages.push(response_message);

            try {
                // Moodle restricts the question to the documents of this activity.
                const response = await Communication.webservice("rag_query", {
                    cmid: _this.$store.getters.getCMID,
                    prompt: message,
                });
                response_message.message = response.response + this.formatSources(response.sources);
                Communication.webservice("triggerEvent", {
                    cmid: _this.$store.getters.getCMID,
                    action: "rag_response",
                    value: JSON.stringify(response_message),
                });
            } catch (error) {
                console.error("@RAGChat: document chat request failed", error);
                response_message.message = error.message || "Error: Unable to get a response.";
            }
        },

        formatSources: function (sources) {
            const labels = [...new Set((sources || [])
                .map((s) => (s.page ? `${s.name} (S. ${s.page})` : s.name))
                .filter((label) => label))];
            return labels.length ? "\n\n*Quellen: " + labels.join(", ") + "*" : "";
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

.settings-icon {
    font-size:1.5em; 
    color:#555;
    cursor:pointer;
}

.settings-icon:hover{
    color:#004c97;
}
</style>