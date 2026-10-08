<template>
    <div>
        <label class="file-upload">
            <div class="w50 filename-container">
                <span v-if="isProcessing">
                    <font-awesome-icon class="fa-spin" icon="spinner" aria-hidden="true" />
                    Indexierung läuft: </span>
                <span v-if="selectedFile">{{ selectedFile.name }}</span>
            </div>
            <div aria-live="polite" class="sr-only">
                <span v-if="isProcessing">Indexierung läuft</span>
                <span v-else-if="selectedFile">Datei {{ selectedFile.name }} ausgewählt</span>
            </div>
            <div style="display: table-cell;">
                <label for="pdf-upload" v-if="!isProcessing"
                    :class="{ 'btn btn-primary btn-sm': selectedFile == null, 'btn btn-light btn-sm': selectedFile != null }">
                    PDF auswählen
                </label>
                <input id="pdf-upload" v-if="!isProcessing" class="btn btn-primary btn-sm"
                    title="Die hochgeladene Lernressource wird gerade verarbeitet." type="file"
                    @change="handleFileUpload" accept="application/pdf" />
                <button v-if="selectedFile && !isProcessing" class="btn btn-primary btn-sm" @click="sendToWebService">
                    PDF hochladen
                </button>
            </div>
        </label>
        <div v-if="debug && webServiceResponse">
            {{ webServiceResponse }}
        </div>
    </div>
</template>

<script>
import Communication from "../classes/communication";

export default {
    data() {
        return {
            selectedFile: null,
            isProcessing: false,
            webServiceResponse: null,
            debug: false
        };
    },
    methods: {
        // Handles file selection
        handleFileUpload(event) {
            this.selectedFile = event.target.files[0];
        },

        // Sends the file to Moodle, which stores it and adds it to the document index.
        async sendToWebService() {
            if (!this.selectedFile) {
                alert("Please select a file first.");
                return;
            }
            this.isProcessing = true;
            try {
                const response = await Communication.webservice("document_upload", {
                    cmid: this.$store.getters.getCMID,
                    file: await this.readAsBase64(this.selectedFile),
                    filename: this.selectedFile.name,
                    mimetype: this.selectedFile.type,
                });
                this.webServiceResponse = { error: false, id: response.id, filename: this.selectedFile.name };
            } catch (error) {
                console.error("Error uploading document:", error);
                this.webServiceResponse = {
                    error: true,
                    msg: error.message || 'Bei der Verarbeitung des hochgeladenen Dokuments ist ein Problem aufgetreten',
                };
            }
            this.$emit("document_uploaded", this.webServiceResponse);
            this.selectedFile = null;
            this.isProcessing = false;
        },

        readAsBase64(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result.split(',')[1]); // remove data:... prefix
                reader.onerror = () => reject(reader.error);
                reader.readAsDataURL(file);
            });
        },
    },
};
</script>

<style scoped>
input {
    margin-bottom: 10px;
}

button {
    margin-left: 10px;
    padding: 8px 0px 8px 12px;
    background-color: #007bff;
    color: white;
    border: none;
    cursor: pointer;
}

button:disabled {
    background-color: #ccc;
}

input[type="file"] {
    display: none;
}

.file-upload {
    display: inline-block;
    cursor: pointer;
}

.fa-spinner {
    margin-right: 5px;
    font-size: 1.2em;
}

.filename-container {
    display: table-cell;
    max-width: 250px;
    /* Adjust width as needed */
    white-space: normal;
    word-wrap: break-word;
    overflow-wrap: break-word;
}
</style>