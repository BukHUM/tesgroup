@push('styles')
<style>
/* ข้อความยาว (path, log) ไม่ล้นการ์ด timeline */
.feedback-activity-body,
.feedback-rich-body {
    max-width: 100%;
    min-width: 0;
    overflow-wrap: anywhere;
    word-break: break-word;
}
.feedback-rich-body p { margin: 0.35em 0; }
.feedback-rich-body p:first-child { margin-top: 0; }
.feedback-rich-body p:last-child { margin-bottom: 0; }
.feedback-rich-body ul,
.feedback-rich-body ol { margin: 0.5em 0; padding-left: 1.25rem; }
.feedback-rich-body ul { list-style-type: disc; }
.feedback-rich-body ol { list-style-type: decimal; }
.feedback-rich-body a { color: #1e88e5; text-decoration: underline; }
.feedback-rich-body a:hover { color: #1565c0; }
.feedback-rich-body blockquote {
    margin: 0.5em 0;
    padding-left: 0.75rem;
    border-left: 3px solid #e5e7eb;
    color: #4b5563;
}
.feedback-rich-body h2 { font-size: 1.05rem; font-weight: 600; margin: 0.5em 0 0.25em; }
.feedback-rich-body h3 { font-size: 0.95rem; font-weight: 600; margin: 0.5em 0 0.25em; }
.feedback-rich-body code {
    font-size: 0.85em;
    background: #f3f4f6;
    padding: 0.1em 0.35em;
    border-radius: 0.25rem;
}
.feedback-rich-body pre {
    background: #f3f4f6;
    padding: 0.75rem;
    border-radius: 0.5rem;
    overflow-x: auto;
    overflow-wrap: anywhere;
    word-break: break-word;
    white-space: pre-wrap;
    max-width: 100%;
    font-size: 0.85em;
}
#feedback-body-editor .ql-toolbar {
    border: 1px solid #e5e7eb;
    border-bottom: none;
    border-radius: 0.75rem 0.75rem 0 0;
    background: #fafafa;
}
#feedback-body-editor .ql-container {
    border: 1px solid #e5e7eb;
    border-radius: 0 0 0.75rem 0.75rem;
    font-family: 'Prompt', ui-sans-serif, system-ui, sans-serif;
    font-size: 0.875rem;
    min-height: 200px;
}
#feedback-body-editor .ql-editor {
    min-height: 200px;
}
#feedback-body-editor .ql-container.ql-focused,
#feedback-body-editor:focus-within .ql-toolbar,
#feedback-body-editor:focus-within .ql-container {
    border-color: #42a5f5;
    box-shadow: 0 0 0 3px rgb(66 165 245 / 0.18);
}
#feedback-body-editor .ql-editor:focus {
    outline: none;
}
#feedback-body-editor.ql-error .ql-container,
#feedback-body-editor.ql-error .ql-toolbar {
    border-color: #ef4444;
}
</style>
@endpush
