import Vue from "vue";
import { store } from "./store";
import router from './router';
import ChatApp from "./ChatApp.vue";

import { library } from '@fortawesome/fontawesome-svg-core';
import { faCopy, faCog, faThumbsDown, faThumbsUp, faCheck } from '@fortawesome/free-solid-svg-icons';
import { FontAwesomeIcon } from '@fortawesome/vue-fontawesome';

/**
 * Mounts the chat. All LLM, RAG and agent requests go through Moodle web services.
 *
 * @param {*} context Includes system_name, course_id, course_module_id, context_id, is_admin, page_instance_id
 */
function initOpenChat(context) {
  
  store.commit("setPageInstanceId", context.page_instance_id);
  store.commit("setSystemContext", {"systemName": context.system_name, "courseID": context.course_id });
  store.commit("setAdmin", context.is_admin);
  store.commit("setCourseModuleID", context.course_module_id);
  store.commit("setPageInstanceId", context.page_instance_id)
  store.commit("setContextID", context.context_id);

  // Open the chat in the mode the activity is set to.
  store.dispatch("loadPluginSettings").then(() => {
    const mode = store.getters.getChatModus;
    if (mode && router.currentRoute.path !== "/" + mode) {
      router.push("/" + mode).catch(() => {});
    }
  });
  store.dispatch("loadPreference");
  store.dispatch("loadComponentStrings");


  library.add(faCopy, faCog, faThumbsDown, faThumbsUp, faCheck);

  Vue.component('font-awesome-icon', FontAwesomeIcon);

  new Vue({
    el: "#OpenChatApp",
    store,
    router,
    render: (h) => h(ChatApp),
  });
}

export { initOpenChat };
