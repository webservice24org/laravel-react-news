function initNewsComments() {
    const form = document.getElementById('news-comment-form');
    if (!form || form.dataset.initialized === 'true') return;

    const formLocation = document.getElementById('comment-form-location');
    const parentInput = document.getElementById('comment-parent-id');
    const replyIndicator = document.getElementById('comment-reply-indicator');
    const replyLabel = document.getElementById('comment-reply-label');
    const cancelReplyButton = document.getElementById('comment-cancel-reply');
    const bodyInput = document.getElementById('comment-body');
    const counter = document.getElementById('comment-character-count');
    const submitButton = document.getElementById('comment-submit-button');
    const submitLabel = document.getElementById('comment-submit-label');
    const message = document.getElementById('comment-form-message');

    if (!parentInput || !replyIndicator || !replyLabel || !bodyInput || !counter ||
        !submitButton || !submitLabel || !message) return;

    form.dataset.initialized = 'true';
    const fields = ['guest_name', 'guest_email', 'body'];
    const formatNumber = (number) => new Intl.NumberFormat('bn-BD', {
        useGrouping: false,
    }).format(number);

    function fieldElement(name) {
        return form.elements.namedItem(name);
    }

    function clearErrors() {
        for (const field of fields) {
            const error = document.getElementById(`comment-error-${field}`);
            const input = fieldElement(field);
            if (error) {
                error.textContent = '';
                error.classList.add('hidden');
            }
            if (input) {
                input.removeAttribute('aria-invalid');
                input.setAttribute('aria-describedby', field === 'body'
                    ? 'comment-character-count comment-error-body'
                    : `comment-error-${field}`);
            }
        }
    }

    function showMessage(text, type = 'error') {
        message.textContent = text;
        message.className = type === 'success'
            ? 'rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm leading-6 text-green-800'
            : 'rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm leading-6 text-red-800';
        message.setAttribute('role', type === 'success' ? 'status' : 'alert');
        message.focus({ preventScroll: true });
    }

    function hideMessage() {
        message.classList.add('hidden');
        message.textContent = '';
    }

    function cancelReplyMode() {
        parentInput.value = '';
        replyLabel.textContent = '';
        replyIndicator.classList.add('hidden');
        replyIndicator.classList.remove('flex');
    }

    function updateCounter() {
        // Use the same UTF-16 length as the browser's maxlength attribute.
        counter.textContent = `${formatNumber(bodyInput.value.length)} / ৩০০০`;
    }

    function showValidationErrors(errors) {
        let firstInvalid = null;
        for (const [field, messages] of Object.entries(errors)) {
            const error = document.getElementById(`comment-error-${field}`);
            const input = fieldElement(field);
            if (!error || !input) continue;
            error.textContent = Array.isArray(messages) ? (messages[0] || '') : String(messages);
            error.classList.remove('hidden');
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', field === 'body'
                ? `comment-character-count ${error.id}` : error.id);
            firstInvalid ||= input;
        }
        return firstInvalid;
    }

    const replyButtons = Array.from(document.querySelectorAll('.news-comment-reply'));

    function activateReply(button, focus = true) {
        parentInput.value = button.dataset.commentId || '';
        replyLabel.textContent = `${button.dataset.commentAuthor || 'পাঠক'}-এর মন্তব্যের উত্তর`;
        replyIndicator.classList.remove('hidden');
        replyIndicator.classList.add('flex');
        hideMessage();
        clearErrors();
        if (focus) {
            formLocation?.scrollIntoView({
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                block: 'center',
            });
            bodyInput.focus({ preventScroll: true });
        }
    }

    for (const button of replyButtons) {
        button.addEventListener('click', () => activateReply(button));
    }

    cancelReplyButton?.addEventListener('click', () => {
        cancelReplyMode();
        bodyInput.focus();
    });

    if (parentInput.value) {
        const matchingButton = replyButtons.find(
            (button) => button.dataset.commentId === parentInput.value
        );
        if (matchingButton) activateReply(matchingButton, false);
        else cancelReplyMode();
    }

    bodyInput.addEventListener('input', updateCounter);
    updateCounter();

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submitButton.disabled) return;

        clearErrors();
        hideMessage();
        submitButton.disabled = true;
        submitButton.setAttribute('aria-busy', 'true');
        submitLabel.textContent = 'জমা হচ্ছে...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            const contentType = response.headers.get('content-type') || '';
            const data = contentType.includes('application/json')
                ? await response.json().catch(() => ({})) : {};

            if (response.status === 422) {
                const invalid = showValidationErrors(data.errors || {});
                const knownError = data.errors?.parent_id?.[0] || data.errors?.news?.[0];
                showMessage(knownError || 'অনুগ্রহ করে তথ্যগুলো যাচাই করুন।');
                invalid?.focus({ preventScroll: true });
                return;
            }
            if (response.status === 419) {
                showMessage('আপনার সেশন শেষ হয়েছে। পৃষ্ঠাটি রিফ্রেশ করে আবার চেষ্টা করুন।');
                return;
            }
            if (response.status === 429) {
                showMessage('আপনি অল্প সময়ে অনেক মন্তব্য করেছেন। কিছুক্ষণ পর আবার চেষ্টা করুন।');
                return;
            }
            if (!response.ok) {
                showMessage('সার্ভারে সমস্যা হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।');
                return;
            }

            form.reset();
            cancelReplyMode();
            updateCounter();
            showMessage(data.message || 'আপনার মন্তব্য গ্রহণ করা হয়েছে। অনুমোদনের পর প্রকাশিত হবে।', 'success');
        } catch {
            // Leave all fields intact for manual retry; a network error does not prove the request failed.
            showMessage('সংযোগে সমস্যা হয়েছে। মন্তব্য জমা হয়েছে কি না নিশ্চিত হওয়া যায়নি। আবার জমা দেওয়ার আগে কিছুক্ষণ অপেক্ষা করুন।');
        } finally {
            submitButton.disabled = false;
            submitButton.removeAttribute('aria-busy');
            submitLabel.textContent = 'মন্তব্য জমা দিন';
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNewsComments);
} else {
    initNewsComments();
}
