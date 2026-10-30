/**
 * Widget CSS, scoped by the Shadow DOM so the host page cannot affect it.
 * Brand colors come from the --dc-brand / --dc-on-brand custom properties.
 */
export const styles = `
:host { all: initial; }
* { box-sizing: border-box; }
.dc-root { position: fixed; bottom: 20px; right: 20px; z-index: 2147483000; font: 14px/1.5 ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #0f172a; }
button { font: inherit; cursor: pointer; }
.dc-launcher { width: 60px; height: 60px; border-radius: 50%; border: 0; background: var(--dc-brand); color: var(--dc-on-brand); box-shadow: 0 10px 30px -8px rgba(15,23,42,.45); display: grid; place-items: center; transition: transform .2s ease; }
.dc-launcher:hover { transform: scale(1.06); }
.dc-launcher:focus-visible { outline: 3px solid color-mix(in srgb, var(--dc-brand) 40%, white); outline-offset: 3px; }
.dc-launcher svg { width: 28px; height: 28px; }
.dc-panel { position: absolute; bottom: 76px; right: 0; width: 380px; height: min(620px, calc(100vh - 120px)); background: #fff; border-radius: 18px; box-shadow: 0 24px 60px -12px rgba(15,23,42,.35); display: flex; flex-direction: column; overflow: hidden; border: 1px solid #e2e8f0; opacity: 0; transform: translateY(12px) scale(.98); pointer-events: none; transition: opacity .18s ease, transform .18s ease; }
.dc-open .dc-panel { opacity: 1; transform: none; pointer-events: auto; }
.dc-header { background: var(--dc-brand); color: var(--dc-on-brand); padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
.dc-avatar { width: 36px; height: 36px; border-radius: 10px; background: rgba(255,255,255,.2); display: grid; place-items: center; font-weight: 700; overflow: hidden; flex-shrink: 0; }
.dc-avatar img { width: 100%; height: 100%; object-fit: contain; background: #fff; }
.dc-title { flex: 1; min-width: 0; }
.dc-title strong { display: block; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dc-title span { font-size: 12px; opacity: .85; }
.dc-icon-button { background: transparent; border: 0; color: inherit; width: 32px; height: 32px; border-radius: 8px; display: grid; place-items: center; opacity: .85; }
.dc-icon-button:hover { opacity: 1; background: rgba(255,255,255,.15); }
.dc-body { flex: 1; overflow-y: auto; padding: 16px; background: #f8fafc; display: flex; flex-direction: column; gap: 14px; }
.dc-row { display: flex; }
.dc-row.dc-user { justify-content: flex-end; }
.dc-bubble { max-width: 86%; padding: 10px 13px; border-radius: 16px; white-space: normal; word-wrap: break-word; }
.dc-user .dc-bubble { background: var(--dc-brand); color: var(--dc-on-brand); border-bottom-right-radius: 4px; white-space: pre-line; }
.dc-assistant .dc-bubble { background: #fff; border: 1px solid #e2e8f0; border-top-left-radius: 4px; }
.dc-bubble p { margin: 0 0 8px; } .dc-bubble p:last-child { margin: 0; }
.dc-bubble ul, .dc-bubble ol { margin: 0 0 8px; padding-left: 20px; }
.dc-marker { display: inline-block; min-width: 18px; padding: 0 4px; margin: 0 1px; border-radius: 4px; background: color-mix(in srgb, var(--dc-brand) 12%, white); color: #0f172a; font-size: 10px; font-weight: 700; line-height: 16px; text-align: center; vertical-align: 2px; border: 0; }
.dc-error { color: #b91c1c; }
.dc-error button { background: none; border: 0; color: #b91c1c; text-decoration: underline; padding: 0; margin-top: 4px; }
.dc-sources { margin-top: 10px; padding-top: 8px; border-top: 1px solid #f1f5f9; }
.dc-sources-label { font-size: 11px; font-weight: 600; color: #64748b; margin-bottom: 4px; }
.dc-source { display: block; width: 100%; text-align: left; background: #f1f5f9; border: 0; border-radius: 8px; padding: 6px 8px; margin-top: 4px; font-size: 12px; color: #334155; }
.dc-source:hover { background: color-mix(in srgb, var(--dc-brand) 10%, white); }
.dc-excerpt { margin: 6px 0 2px; padding: 8px 10px; border-left: 3px solid var(--dc-brand); background: #f8fafc; font-size: 12px; color: #475569; white-space: pre-line; max-height: 180px; overflow-y: auto; }
.dc-meta { display: flex; align-items: center; gap: 4px; margin-top: 4px; padding-left: 4px; }
.dc-feedback { background: none; border: 0; color: #94a3b8; width: 26px; height: 26px; border-radius: 6px; display: grid; place-items: center; }
.dc-feedback:hover { background: #f1f5f9; color: #475569; }
.dc-feedback[aria-pressed="true"].dc-up { color: #059669; background: #ecfdf5; }
.dc-feedback[aria-pressed="true"].dc-down { color: #dc2626; background: #fef2f2; }
.dc-feedback svg { width: 15px; height: 15px; }
.dc-typing { display: inline-flex; gap: 4px; padding: 4px 0; }
.dc-typing span { width: 6px; height: 6px; border-radius: 50%; background: #94a3b8; animation: dc-bounce 1s infinite ease-in-out; }
.dc-typing span:nth-child(2) { animation-delay: .15s; } .dc-typing span:nth-child(3) { animation-delay: .3s; }
@keyframes dc-bounce { 0%, 80%, 100% { transform: translateY(0); opacity: .5; } 40% { transform: translateY(-4px); opacity: 1; } }
.dc-starters { display: flex; flex-direction: column; gap: 8px; margin-top: 4px; }
.dc-starter { text-align: left; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 9px 12px; color: #334155; }
.dc-starter:hover { border-color: var(--dc-brand); }
.dc-composer { border-top: 1px solid #e2e8f0; padding: 10px; display: flex; gap: 8px; align-items: flex-end; background: #fff; }
.dc-composer textarea { flex: 1; resize: none; border: 1px solid #e2e8f0; border-radius: 12px; padding: 9px 12px; font: inherit; max-height: 120px; min-height: 40px; outline: none; color: #0f172a; background: #fff; }
.dc-composer textarea:focus { border-color: var(--dc-brand); box-shadow: 0 0 0 3px color-mix(in srgb, var(--dc-brand) 18%, white); }
.dc-send { width: 40px; height: 40px; border-radius: 12px; border: 0; background: var(--dc-brand); color: var(--dc-on-brand); display: grid; place-items: center; flex-shrink: 0; }
.dc-send:disabled { opacity: .45; cursor: default; }
.dc-send svg { width: 18px; height: 18px; }
.dc-notice { margin: 0 10px 8px; padding: 8px 10px; border-radius: 10px; background: #fef2f2; color: #991b1b; font-size: 12px; }
.dc-footer { text-align: center; font-size: 11px; color: #94a3b8; padding: 0 0 8px; background: #fff; }
@media (max-width: 480px) {
  .dc-root { bottom: 16px; right: 16px; }
  .dc-panel { position: fixed; inset: 0; width: auto; height: auto; border-radius: 0; bottom: 0; }
}
`;
