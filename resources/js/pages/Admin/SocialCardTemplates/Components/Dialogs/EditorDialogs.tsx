import { useEditor } from "../../context/useEditor";

import ConfirmDialog from "./ConfirmDialog"; // Adjust relative path if needed
import SaveTemplateDialog from "./SaveTemplateDialog";

export default function EditorDialogs() {
    const {
        saveDialogOpen,
        templateName,
        templateSlug,
        templateStatus,
        closeSaveDialog,
        saveTemplate,
        isSaving,
        duplicateConfirmOpen,
        closeDuplicateConfirm,
        saveAndDuplicateTemplate,
        isDuplicating,
        deleteConfirmOpen,
        closeDeleteConfirm,
        performDeleteTemplate,
        isDeleting,
    } = useEditor();



    return (
        <>
            <SaveTemplateDialog
                open={saveDialogOpen}
                initialName={templateName}
                initialSlug={templateSlug}
                initialStatus={templateStatus}
                onClose={closeSaveDialog}
                onSave={saveTemplate}
                isSaving={isSaving}
            />

            <ConfirmDialog
                open={duplicateConfirmOpen}
                title="Unsaved changes"
                description="This template has unsaved changes. Would you like to save them before duplicating?"
                confirmLabel="Save & Duplicate"
                cancelLabel="Cancel"
                loading={isSaving || isDuplicating}
                onCancel={closeDuplicateConfirm}
                onConfirm={saveAndDuplicateTemplate}
            />

            <ConfirmDialog
                open={deleteConfirmOpen}
                title="Delete Template"
                description="Are you sure you want to delete this template? This action cannot be undone."
                confirmLabel="Delete"
                cancelLabel="Cancel"
                loading={isDeleting}
                onCancel={
                    closeDeleteConfirm
                }
                onConfirm={
                    performDeleteTemplate
                }
            />
        </>
    );
}