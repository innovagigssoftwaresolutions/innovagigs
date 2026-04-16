<div class="code-wrapper" style="position:relative;">
    <textarea class="hidden-code-storage" style="display:none;">{{ $data['code'] }}</textarea>

    <button onclick="copyCode(this)" class="copy-btn postion-absolute top-2 right-2" title="Copy to clipboard">
        <svg class="copy-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
        </svg>
        <svg class="success-icon hidden" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
            fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
        <span class="copy-text px-1" style="font-size: 12px;">copy code</span>
    </button>

    <pre class="code-block language-{{ $data['language'] ?? 'plaintext' }}">
<code class="language-{{ $data['language'] ?? 'plaintext' }}" style="border-radius:12px;overflow-x:auto;">{{ trim($data['code']) }}</code>
    </pre>
</div>

<style>
    /* General Styles */
    /* .code-block {
        border-radius: 12px;
        padding: 16px;
        background-color: #1e1e1e;
        color: #f8f8f2;
        overflow-x: auto;
        display: block;
        width: 100%;
    } */

    /* Mobile Specific Styles (Screens smaller than 768px) */
    /* @media screen and (max-width: 767px) {
        .code-block {
            font-size: 12px;
            padding: 12px;
            max-width: 92vw;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.5;
        }
    } */

    /* Desktop Specific Styles */
    /* @media screen and (min-width: 768px) {
        .code-block {
            font-size: 14px;
            max-width: 100%;
        }
    } */

    .copy-btn {
        position: absolute;
        top: 12px;
        right: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(55, 65, 81, 0.8);
        /* Slate-700 with transparency */
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.1);
        padding: 8px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s ease;
        z-index: 10;
    }

    .copy-btn:hover {
        background: #1f2937;
        /* Slate-800 */
        border-color: #6366f1;
        /* Indigo border on hover */
        transform: translateY(-1px);
    }

    .copy-btn .hidden {
        display: none;
    }

    /* Tooltip or feedback logic can be added here if needed */
</style>

<script>
    function copyCode(button) {
        // 1. Find the textarea in the same wrapper as the button
        const container = button.closest('.code-wrapper');
        const storage = container.querySelector('.hidden-code-storage');
        const textToCopy = storage.value;

        const copyIcon = button.querySelector('.copy-icon');
        const successIcon = button.querySelector('.success-icon');
        const btnText = button.querySelector('.copy-text');

        // 2. The "Modern" Copy Logic (Primary)
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(textToCopy).then(() => {
                showSuccess(button, copyIcon, successIcon, btnText);
            }).catch(err => {
                // If API fails, try the "Fallback" method
                fallbackCopy(textToCopy, button, copyIcon, successIcon, btnText);
            });
        } else {
            // 3. The "Fallback" Logic (For non-HTTPS or old browsers)
            fallbackCopy(textToCopy, button, copyIcon, successIcon, btnText);
        }
    }

    function fallbackCopy(text, button, copyIcon, successIcon, btnText) {
        const textArea = document.createElement("textarea");
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        try {
            document.execCommand('copy');
            showSuccess(button, copyIcon, successIcon, btnText);
        } catch (err) {
            alert('Unable to copy. Please copy manually.');
        }
        document.body.removeChild(textArea);
    }

    function showSuccess(button, icon, success, text) {
        icon.classList.add('hidden');
        success.classList.remove('hidden');
        if(text) text.innerText = 'Copied!';
        button.style.borderColor = '#10b981';

        setTimeout(() => {
            icon.classList.remove('hidden');
            success.classList.add('hidden');
            if(text) text.innerText = 'copy';
            button.style.borderColor = 'rgba(255, 255, 255, 0.1)';
        }, 2000);
    }
</script>