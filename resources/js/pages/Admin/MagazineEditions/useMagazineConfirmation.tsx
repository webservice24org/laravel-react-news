import { useRef, useState } from 'react';
import ConfirmDialog from '@/pages/Admin/SocialCardTemplates/Components/Dialogs/ConfirmDialog';

export interface Confirmation {
    title: string;
    description: string;
    confirmLabel: string;
    destructive?: boolean;
    action: () => void;
}

// A synchronous one-shot gate prevents double-clicks and stale queued actions.
export function createConfirmationGate() {
    let pending: Confirmation | null = null;
    return {
        request(next: Confirmation) { if (pending) return false; pending = next; return true; },
        isPending() { return pending !== null; },
        cancel() { pending = null; },
        take() { const next = pending; pending = null; return next; },
    };
}

export function useMagazineConfirmation() {
    const gate = useRef(createConfirmationGate()).current;
    const [pending, setPending] = useState<Confirmation | null>(null);
    const opener = useRef<HTMLElement | null>(null);
    const restoreOnClose = useRef(false);
    function request(next: Confirmation) {
        if (!gate.request(next)) return;
        opener.current = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        restoreOnClose.current = false;
        setPending(next);
    }
    function cancel() { gate.cancel(); restoreOnClose.current = true; setPending(null); }
    function confirm() { const next = gate.take(); restoreOnClose.current = false; setPending(null); next?.action(); }
    function restoreFocus(event: Event) {
        const target = opener.current;
        if (restoreOnClose.current && target?.isConnected && !target.matches(':disabled') && !target.closest('[data-state="closed"]')) {
            event.preventDefault();
            target.focus({ preventScroll: true });
        }
        opener.current = null;
        restoreOnClose.current = false;
    }
    // Keep the nested Radix dialog inside its parent dialog's React tree.
    const dialog = <ConfirmDialog open={pending !== null} title={pending?.title ?? 'Confirm action'}
        description={pending?.description ?? ''} confirmLabel={pending?.confirmLabel ?? 'Confirm'}
        destructive={pending?.destructive ?? false} onCancel={cancel} onConfirm={confirm}
        contentClassName="max-h-[90dvh] overflow-y-auto [overflow-wrap:anywhere]" onCloseAutoFocus={restoreFocus} />;
    return { request, isPending: gate.isPending, dialog, pending: pending !== null };
}
