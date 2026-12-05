{{-- ستايل «التزامي وفريقي»: نفس توكنز بوابة الطالب (--sp-*) عشان الشكل يفضل متّسق --}}
<style>
.scx{display:grid;gap:18px}
.scx-hero{background:#2f2e43;color:#fff;border-radius:30px;padding:24px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:20px;align-items:center;box-shadow:var(--sp-shadow);position:relative;overflow:hidden}
.scx-hero::before{content:"";position:absolute;inset-inline-end:-50px;top:-70px;width:230px;height:230px;border-radius:50%;background:radial-gradient(circle,rgba(174,217,234,.28),transparent 70%)}
.scx-hero small{color:#C9C8DA;font-size:13px;font-weight:700}
.scx-hero h1{margin:4px 0 8px;font-size:22px;font-weight:900;line-height:1.35}
.scx-tags{display:flex;gap:6px;flex-wrap:wrap}
.scx-tag{font-size:12px;font-weight:800;border-radius:30px;padding:3px 12px;background:rgba(255,255,255,.12);color:#fff}
.scx-ring{--p:0;--c:#aed9ea;width:116px;height:116px;border-radius:50%;background:conic-gradient(var(--c) calc(var(--p)*1%),rgba(255,255,255,.14) 0);display:grid;place-items:center;position:relative;z-index:1}
.scx-ring>div{width:92px;height:92px;border-radius:50%;background:#2f2e43;display:grid;place-items:center;text-align:center}
.scx-ring b{font-size:28px;font-weight:900;line-height:1}
.scx-ring span{font-size:11px;color:#C9C8DA;font-weight:700}
.scx-grid{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:18px;align-items:start}
.scx-card{background:var(--sp-card);border-radius:var(--sp-radius-card);box-shadow:var(--sp-shadow);overflow:hidden}
.scx-ch{display:flex;align-items:center;gap:10px;padding:16px 18px 10px}
.scx-ch h2{margin:0;font-size:16px;font-weight:900;flex:1}
.scx-ch small{display:block;color:var(--sp-muted);font-size:12px;font-weight:600}
.scx-bub{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;font-size:16px;color:var(--sp-accent-text);flex:none}
.scx-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
.scx-stat{background:var(--sp-card);border-radius:var(--sp-radius-card);box-shadow:var(--sp-shadow);padding:14px;text-align:center}
.scx-stat b{display:block;font-size:22px;font-weight:900}
.scx-stat span{font-size:12px;color:var(--sp-muted);font-weight:700}
.scx-list{list-style:none;margin:0;padding:0 8px 10px}
.scx-row{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:12px;align-items:center;padding:11px 10px;border-radius:14px}
.scx-row+.scx-row{border-top:1px solid #efeff1}
.scx-row b{font-size:14px;font-weight:800}
.scx-row small{display:block;font-size:12px;color:var(--sp-muted);font-weight:600}
a.scx-row{color:inherit;text-decoration:none} a.scx-row:hover{background:#f7f7f5}
.scx-pill{display:inline-block;font-size:11.5px;font-weight:800;border-radius:30px;padding:3px 11px;white-space:nowrap}
.scx-p-ok{background:#d7eef5;color:#0b5468} .scx-p-wait{background:#f9f0d7;color:#7a5600} .scx-p-bad{background:#fde2df;color:#a3261b} .scx-p-mute{background:#efeff1;color:#6b6b76} .scx-p-info{background:#dcdef2;color:#2f2e6b}
.scx-team{padding:0 18px 16px}
.scx-team-name{display:flex;align-items:center;gap:8px;font-weight:900;font-size:17px;margin-bottom:10px}
.scx-team-name i{width:12px;height:12px;border-radius:4px;background:var(--c,#aed9ea)}
.scx-members{display:flex;flex-wrap:wrap;gap:8px}
.scx-member{display:flex;align-items:center;gap:8px;background:#f7f7f5;border-radius:30px;padding:4px 12px 4px 4px;font-size:13px;font-weight:700}
.scx-member .scx-av{width:28px;height:28px;border-radius:50%;background:var(--sp-mint);display:grid;place-items:center;font-weight:900;font-size:12px;color:var(--sp-accent-text)}
.scx-member.is-lead{background:#f9f0d7}
.scx-member .fa-crown{color:#c98a00}
.scx-member.is-me{outline:2px solid var(--sp-accent)}
.scx-warn{margin:0 18px 14px;padding:12px 14px;border-radius:16px;font-size:13px;font-weight:700}
.scx-warn.notice{background:#dcdef2;color:#2f2e6b} .scx-warn.warning{background:#f9f0d7;color:#7a5600} .scx-warn.at_risk{background:#fde2df;color:#a3261b}
.scx-pts{font-weight:900;font-size:15px} .scx-neg{color:#a3261b} .scx-pos{color:#0b7a4b}
.scx-empty{padding:6px 18px 18px;color:var(--sp-muted);font-size:13px;font-weight:600}
.scx-att{display:flex;flex-wrap:wrap;gap:6px;padding:0 18px 16px}
.scx-att span{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;font-size:12px;font-weight:900;background:#efeff1;color:#9a9aa5}
.scx-att .p{background:#d7eef5;color:#0b5468} .scx-att .l{background:#f9f0d7;color:#7a5600} .scx-att .a{background:#fde2df;color:#a3261b} .scx-att .e{background:#dcdef2;color:#2f2e6b}
.scx-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;border:0;border-radius:30px;padding:10px 20px;font-weight:900;font-size:14px;background:var(--sp-accent);color:var(--sp-accent-text);cursor:pointer;text-decoration:none;font-family:inherit}
.scx-btn:hover{filter:brightness(.96)}
.scx-btn.ghost{background:#efeff1;color:var(--sp-text)}
.scx-form{display:grid;gap:12px;padding:0 18px 18px}
.scx-form textarea{width:100%;min-height:140px;border:1.5px solid #e4e4e8;border-radius:16px;padding:12px 14px;font-family:inherit;font-size:14px;resize:vertical}
.scx-form textarea:focus{outline:none;border-color:var(--sp-accent);box-shadow:0 0 0 3px rgba(174,217,234,.45)}
.scx-form input[type=file]{font-family:inherit;font-size:13px}
.scx-note{margin:0 18px 14px;padding:12px 14px;border-radius:16px;background:#f7f7f5;font-size:13px;font-weight:600;color:var(--sp-muted)}
.scx-body{padding:0 18px 16px;font-size:14px;line-height:1.8;white-space:pre-line}
@media (max-width:900px){.scx-grid{grid-template-columns:1fr}.scx-hero{grid-template-columns:1fr}.scx-stats{grid-template-columns:repeat(2,1fr)}}
</style>
