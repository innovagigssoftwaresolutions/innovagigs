@php
    $language = $cell->content['language'] ?? 'plaintext';
    $code = $cell->content['code'] ?? '';
    $title = $cell->content['title'] ?? null;
@endphp
<div>
    @if ($title)
        <div style="font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; opacity: 0.5; margin-bottom: 8px;">
            {{ $title }} <span style="opacity: 0.7;">· {{ $language }}</span>
        </div>
    @endif
    <div class="code-wrapper" style="position: relative;">
        <textarea class="hidden-code-storage" style="display: none;">{{ $code }}</textarea>
        <button onclick="copyCode(this)" class="copy-btn" title="Copy to clipboard">
            <svg class="copy-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
            </svg>
            <svg class="success-icon hidden" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
            <span class="copy-text px-1" style="font-size: 12px;">copy code</span>
        </button>
        <pre class="code-block language-{{ $language }}" style="margin: 0;"><code class="language-{{ $language }}" style="border-radius: 12px; overflow-x: auto;">{{ trim($code) }}</code></pre>
    </div>
</div>

<style>
    .copy-btn {
        position: absolute;
        top: 12px;
        right: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(55, 65, 81, 0.8);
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
        border-color: #6366f1;
        transform: translateY(-1px);
    }

    .copy-btn .hidden {
        display: none;
    }
</style>

@once
    <script>
        function copyCode(button) {
            const container = button.closest('.code-wrapper');
            const storage = container.querySelector('.hidden-code-storage');
            const textToCopy = storage.value;
            const copyIcon = button.querySelector('.copy-icon');
            const successIcon = button.querySelector('.success-icon');
            const btnText = button.querySelector('.copy-text');

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(textToCopy).then(() => {
                    showCellCopySuccess(button, copyIcon, successIcon, btnText);
                }).catch(() => {
                    fallbackCellCopy(textToCopy, button, copyIcon, successIcon, btnText);
                });
            } else {
                fallbackCellCopy(textToCopy, button, copyIcon, successIcon, btnText);
            }
        }

        function fallbackCellCopy(text, button, copyIcon, successIcon, btnText) {
            const textArea = document.createElement("textarea");
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            try {
                document.execCommand('copy');
                showCellCopySuccess(button, copyIcon, successIcon, btnText);
            } catch (err) {
                alert('Unable to copy. Please copy manually.');
            }
            document.body.removeChild(textArea);
        }

        function showCellCopySuccess(button, icon, success, text) {
            icon.classList.add('hidden');
            success.classList.remove('hidden');
            if (text) text.innerText = 'Copied!';
            button.style.borderColor = '#10b981';
            setTimeout(() => {
                icon.classList.remove('hidden');
                success.classList.add('hidden');
                if (text) text.innerText = 'copy code';
                button.style.borderColor = 'rgba(255, 255, 255, 0.1)';
            }, 2000);
        }
    </script>
@endonce
