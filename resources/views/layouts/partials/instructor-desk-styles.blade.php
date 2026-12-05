{{-- مكتب المدرّب: ستايل الإطار الإداري. inline عشان مايعتمدش على ملفات public/public_html. كل الكلاسات بادئة dk- عشان ماتتعارضش مع Tailwind في الصفحات القديمة. --}}
<style id="instructor-desk-css">
:root{
  --dk-nav:#1F3A56; --dk-nav-2:#2B4C6E; --dk-nav-ink:#E8EEF4; --dk-here:#2CA9BD; --dk-head:#4E6A85;
  --dk-bg:#F4F6F8; --dk-teal:#0F7C8C; --dk-teal-soft:#E3F3F5; --dk-panel:#fff; --dk-panel-2:#F7F9FB; --dk-zebra:#FAFBFC;
  --dk-ink:#1E2833; --dk-ink-2:#3F4D5B; --dk-muted:#6B7A89; --dk-line:#E1E6EB; --dk-line-2:#CFD7DF; --dk-title:#4A5866;
  --dk-btn:#0284C7; --dk-btn-2:#0369A1; --dk-link:#0369A1; --dk-link-soft:#E6F3FA;
  --dk-good:#0E7A4D; --dk-good-soft:#E2F3EA; --dk-warn:#8F5500; --dk-warn-soft:#FCF0DA; --dk-bad:#B42318; --dk-bad-soft:#FBE7E5;
}
body.dk-body{margin:0;min-height:100vh;background:var(--dk-bg);color:var(--dk-ink);font-family:"Cairo","Segoe UI",Tahoma,sans-serif;line-height:1.55}
[x-cloak]{display:none!important}
.dk-num{font-family:ui-monospace,Menlo,Consolas,monospace;font-variant-numeric:tabular-nums;font-size:.92em}
.dk-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0)}

/* header: سطر علوي أبيض + شريط أدوات مقسّم مجموعات */
.dk-head{position:sticky;top:0;z-index:40;background:#fff;box-shadow:0 1px 0 var(--dk-line-2),0 2px 6px rgba(30,40,51,.05)}
.dk-topline{display:flex;align-items:center;gap:12px;height:52px;padding:0 16px;border-bottom:1px solid var(--dk-line)}
.dk-brand{display:flex;align-items:center;gap:8px;color:var(--dk-ink)!important;text-decoration:none;white-space:nowrap}
.dk-brand svg{width:26px;height:26px}
.dk-brand span{font-weight:800;font-size:15px}
.dk-brand small{color:var(--dk-muted);font-size:12px;border-inline-start:1px solid var(--dk-line-2);padding-inline-start:8px;font-weight:600}
.dk-search{display:flex;align-items:center;gap:8px;height:34px;width:min(420px,40vw);margin-inline-start:18px;padding:0 12px;border:1px solid var(--dk-line-2);border-radius:4px;background:var(--dk-panel-2);color:var(--dk-muted)}
.dk-search:focus-within{border-color:var(--dk-btn);background:#fff;box-shadow:0 0 0 3px var(--dk-link-soft)}
.dk-search input{flex:1;min-width:0;border:0;background:transparent;font-size:13px;outline:none;color:var(--dk-ink)}
.dk-grow{flex:1 1 auto}
.dk-pop{position:relative;display:flex}
.dk-create{display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 14px;border:0;border-radius:4px;background:var(--dk-btn);color:#fff;font-weight:700;font-size:13px;cursor:pointer}
.dk-create:hover{background:var(--dk-btn-2)}
.dk-ibtn{display:flex;align-items:center;justify-content:center;width:38px;height:38px;border:0;border-radius:4px;background:transparent;color:var(--dk-ink-2);cursor:pointer;position:relative}
.dk-ibtn:hover{background:var(--dk-panel-2)}
.dk-bdg{position:absolute;top:3px;left:3px;background:var(--dk-bad);color:#fff;font-size:10px;font-weight:700;border-radius:99px;padding:0 5px;line-height:1.5}
.dk-userbtn{display:flex;align-items:center;gap:8px;height:38px;padding:0 8px;border:0;border-radius:4px;background:transparent;color:var(--dk-ink-2);cursor:pointer}
.dk-userbtn:hover{background:var(--dk-panel-2)}
.dk-uname{font-size:13px;font-weight:600;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.dk-avatar{width:30px;height:30px;border-radius:99px;background:var(--dk-link-soft);color:var(--dk-link);display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;overflow:hidden}
.dk-avatar img{width:100%;height:100%;object-fit:cover}
.dk-linkbtn{color:var(--dk-link);font-size:12px;background:none;border:0;cursor:pointer}

.dk-ribbon{display:flex;flex-wrap:wrap;align-items:stretch;background:linear-gradient(#FBFCFD,#F1F4F7);border-bottom:1px solid var(--dk-line-2);padding:4px 8px 0}
.dk-group{display:flex;flex-direction:column;padding:0 6px;border-inline-start:1px solid var(--dk-line-2)}
.dk-group:first-child{border-inline-start:0}
.dk-gbtns{display:flex;gap:2px;flex:1}
.dk-gname{text-align:center;font-size:11px;color:var(--dk-muted);font-weight:600;padding:2px 0 4px;letter-spacing:.02em}
.dk-rbtn{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;min-width:68px;padding:6px 8px 5px;border:1px solid transparent;border-radius:4px;background:transparent;color:var(--dk-ink-2)!important;text-decoration:none;cursor:pointer;font-size:12.5px;font-weight:600;white-space:nowrap}
.dk-rbtn>i{font-size:18px;color:var(--dk-head)}
.dk-rbtn:hover{background:#fff;border-color:var(--dk-line-2)}
.dk-rbtn.is-on{background:#fff;border-color:var(--dk-line-2);color:var(--dk-ink)!important;box-shadow:inset 0 -3px 0 var(--dk-here)}
.dk-rbtn.is-on>i{color:var(--dk-here)}
.dk-rbtn .dk-car{font-size:10px;color:var(--dk-muted)}
.dk-rbtn .dk-cnt{position:absolute;top:2px;left:6px}
.dk-cnt{background:var(--dk-bad);color:#fff;font-size:10.5px;font-weight:700;border-radius:99px;padding:0 6px;line-height:1.6}

.dk-menu{position:absolute;top:calc(100% + 4px);left:0;min-width:220px;background:#fff;border:1px solid var(--dk-line-2);border-radius:4px;box-shadow:0 8px 24px rgba(30,40,51,.16);padding:4px 0;z-index:60;max-height:calc(100vh - 140px);overflow:auto}
.dk-ribbon .dk-menu{left:auto;right:0}
.dk-split{align-items:stretch;border:1px solid transparent;border-radius:4px}
.dk-split .dk-rbtn{border-radius:0 4px 4px 0}
.dk-split:hover{border-color:var(--dk-line-2);background:#fff}
.dk-split:hover .dk-rbtn{border-color:transparent}
.dk-split.is-on{border-color:var(--dk-line-2);background:#fff;box-shadow:inset 0 -3px 0 var(--dk-here)}
.dk-split.is-on .dk-rbtn{box-shadow:none;border-color:transparent}
.dk-splitcar{border:0;border-inline-start:1px solid var(--dk-line);background:transparent;color:var(--dk-muted);width:20px;cursor:pointer;font-size:11px;border-radius:4px 0 0 4px}
.dk-splitcar:hover{background:var(--dk-panel-2);color:var(--dk-ink)}
.dk-menu a,.dk-menu button{display:flex;align-items:center;gap:8px;width:100%;text-align:start;padding:8px 14px;color:var(--dk-ink)!important;font-size:13px;text-decoration:none;background:transparent;border:0;cursor:pointer}
.dk-menu a i{width:16px;color:var(--dk-head)}
.dk-menu a:hover,.dk-menu button:hover{background:var(--dk-link-soft)}
.dk-menu .dk-mh{display:block;padding:6px 14px 4px;color:var(--dk-muted);font-size:11.5px}
.dk-menu hr{border:0;border-top:1px solid var(--dk-line);margin:4px 0}
.dk-notif{width:min(360px,92vw);padding:0}
.dk-notif .dk-nh{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-bottom:1px solid var(--dk-line);font-weight:700;font-size:13px}
.dk-notif .dk-ni{display:block;border-bottom:1px solid var(--dk-line)}
.dk-notif .dk-unread{background:var(--dk-link-soft)}

/* page — هوية المدرّب: لوحات بيضا بعناوين فاتحة وأيقونة، جداول خفيفة، أرقام في كروت منفصلة */
.dk-page{padding:20px 24px 64px;max-width:1480px;margin:0 auto}
.dk-crumbs{font-size:12px;color:var(--dk-muted);display:flex;gap:6px;flex-wrap:wrap;margin-bottom:4px}
.dk-crumbs a{color:var(--dk-muted)}
.dk-h1row{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px}
.dk-h1row h1{margin:0;font-size:22px;font-weight:800;color:var(--dk-ink);line-height:1.4}
.dk-h1row .dk-sub1{color:var(--dk-muted);font-size:13px}
.dk-h1row .dk-acts{margin-inline-start:auto;display:flex;gap:8px;flex-wrap:wrap}
.dk-btn{display:inline-flex;align-items:center;gap:6px;height:34px;padding:0 14px;border:1px solid transparent;border-radius:6px;font-size:13px;font-weight:700;color:#fff!important;background:var(--dk-btn);cursor:pointer;white-space:nowrap;text-decoration:none}
.dk-btn:hover{background:var(--dk-btn-2)}
.dk-btn.dk-dark{background:var(--dk-ink)} .dk-btn.dk-slate{background:var(--dk-head)}
.dk-btn.dk-teal{background:var(--dk-teal)} .dk-btn.dk-teal:hover{background:#0B6572}
.dk-btn.dk-ghost{background:#fff;color:var(--dk-ink-2)!important;border-color:var(--dk-line-2);font-weight:600}
.dk-btn.dk-ghost:hover{border-color:var(--dk-muted);background:#fff}
.dk-btn.dk-danger{background:#fff;color:var(--dk-bad)!important;border-color:#F0C5C0;font-weight:600}
.dk-btn.dk-sm{height:28px;padding:0 10px;font-size:12px}
.dk-alert{display:flex;gap:10px;align-items:center;padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:14px;border:1px solid}
.dk-alert.dk-ok{background:var(--dk-good-soft);color:var(--dk-good);border-color:#B9E0CB}
.dk-alert.dk-err{background:var(--dk-bad-soft);color:var(--dk-bad);border-color:#F3C4BE}

.dk-chip{width:30px;height:30px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;flex:none;background:var(--dk-teal-soft);color:var(--dk-teal);font-size:14px}
.dk-chip.dk-c-bad{background:var(--dk-bad-soft);color:var(--dk-bad)} .dk-chip.dk-c-warn{background:var(--dk-warn-soft);color:var(--dk-warn)}
.dk-chip.dk-c-blue{background:var(--dk-link-soft);color:var(--dk-link)} .dk-chip.dk-c-good{background:var(--dk-good-soft);color:var(--dk-good)}

.dk-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-bottom:18px}
.dk-kpi{display:flex;align-items:center;gap:12px;padding:14px 16px;background:#fff;border:1px solid var(--dk-line);border-radius:10px;color:inherit!important;text-decoration:none;transition:border-color .15s}
.dk-kpi:hover{border-color:var(--dk-teal)}
.dk-kpi b{display:block;font-size:24px;font-weight:800;line-height:1.1}
.dk-kpi span{display:block;font-size:12px;font-weight:600;color:var(--dk-muted)}
.dk-kpi b.dk-is-bad{color:var(--dk-bad)} .dk-kpi b.dk-is-warn{color:var(--dk-warn)}

.dk-grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(0,1fr);gap:18px;align-items:start}
.dk-stack{display:grid;gap:18px}
.dk-card{background:#fff;border:1px solid var(--dk-line);border-radius:10px;overflow:hidden;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.dk-dh{display:flex;align-items:center;gap:10px;padding:12px 16px;background:#fff;border-bottom:1px solid var(--dk-line)}
.dk-dh h2{margin:0;font-size:15px;font-weight:800;flex:1;color:var(--dk-ink)}
.dk-dh h2 small{display:block;font-size:12px;font-weight:500;color:var(--dk-muted)}
.dk-dh a{color:var(--dk-teal)!important;font-size:12.5px;font-weight:700;text-decoration:none}
.dk-dh a:hover{text-decoration:underline}
.dk-empty{padding:18px 16px;color:var(--dk-muted);font-size:13px}

.dk-tw{overflow-x:auto}
.dk-tbl{width:100%;border-collapse:collapse;font-size:13px;background:#fff}
.dk-tbl thead tr{background:var(--dk-panel-2)}
.dk-tbl th{text-align:start;padding:9px 14px;font-weight:700;font-size:12px;color:var(--dk-muted);white-space:nowrap;border-bottom:1px solid var(--dk-line)}
.dk-tbl td{padding:10px 14px;border-bottom:1px solid var(--dk-line);vertical-align:middle}
.dk-tbl tbody tr:last-child td{border-bottom:0}
.dk-tbl tbody tr:hover td{background:#F4FAFB}
.dk-rl{color:var(--dk-ink)!important;font-weight:700;text-decoration:none}
.dk-rl:hover{color:var(--dk-teal)!important;text-decoration:underline}
.dk-sub{display:block;color:var(--dk-muted);font-size:12px;font-weight:400}
.dk-dim{color:var(--dk-muted)}
.dk-st{display:inline-block;font-size:11.5px;font-weight:700;padding:1px 10px;border-radius:99px;white-space:nowrap;line-height:1.7}
.dk-st.dk-good{background:var(--dk-good-soft);color:var(--dk-good)} .dk-st.dk-warn{background:var(--dk-warn-soft);color:var(--dk-warn)}
.dk-st.dk-bad{background:var(--dk-bad-soft);color:var(--dk-bad)} .dk-st.dk-mute{background:#EEF1F4;color:var(--dk-muted)} .dk-st.dk-info{background:var(--dk-link-soft);color:var(--dk-link)}
.dk-typ{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:700;white-space:nowrap}
.dk-typ::before{content:"";width:8px;height:8px;border-radius:2px;background:currentColor}
.dk-t-lecture{color:#1D4ED8} .dk-t-assignment{color:#B45309} .dk-t-exam{color:#9D174D} .dk-t-pattern{color:#4B5B6B} .dk-t-other{color:#4B5B6B}

/* قوائم: الفلاتر والجدول في كارت واحد */
.dk-filters{display:flex;gap:8px;flex-wrap:wrap;align-items:center;padding:12px 14px;background:#fff;border:1px solid var(--dk-line);border-bottom:0;border-radius:10px 10px 0 0}
.dk-filters input,.dk-filters select{height:34px;border:1px solid var(--dk-line-2);border-radius:6px;padding:0 10px;background:#fff;font-size:13px}
.dk-filters input:focus,.dk-filters select:focus{outline:none;border-color:var(--dk-teal);box-shadow:0 0 0 3px var(--dk-teal-soft)}
.dk-filters input[type=search]{min-width:260px}
.dk-lvtools{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:8px 14px;background:var(--dk-panel-2);border:1px solid var(--dk-line);border-bottom:0;font-size:12.5px;color:var(--dk-muted)}
.dk-lv{border:1px solid var(--dk-line);background:#fff;border-radius:0 0 10px 10px;overflow:hidden}
.dk-pager{padding:10px 14px}
.dk-seg{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.dk-seg a{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border:1px solid var(--dk-line-2);border-radius:99px;background:#fff;color:var(--dk-ink-2)!important;text-decoration:none;font-weight:600;font-size:13px}
.dk-seg a b{font-weight:700;font-size:11.5px;color:var(--dk-muted)}
.dk-seg a.is-on{background:var(--dk-ink);border-color:var(--dk-ink);color:#fff!important}
.dk-seg a.is-on b{color:#C9D3DC}

/* قائمة مهام الرئيسية */
.dk-tasks{list-style:none;margin:0;padding:0}
.dk-task{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:12px;align-items:center;padding:12px 16px;border-bottom:1px solid var(--dk-line)}
.dk-task:last-child{border-bottom:0}
.dk-task .dk-t-title{font-weight:700}
.dk-task .dk-t-meta{display:block;color:var(--dk-muted);font-size:12px}
.dk-task .dk-t-acts{display:flex;gap:6px;align-items:center}
.dk-task form{margin:0}

/* طابور التصحيح */
.dk-gq{display:grid;gap:12px}
.dk-gitem{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.1fr);gap:0;background:#fff;border:1px solid var(--dk-line);border-radius:10px;overflow:hidden}
.dk-gitem .dk-ginfo{padding:14px 16px;border-inline-end:1px solid var(--dk-line)}
.dk-gitem .dk-ginfo h3{margin:0 0 2px;font-size:15px;font-weight:800}
.dk-gitem .dk-gtext{margin-top:8px;font-size:13px;color:var(--dk-ink-2);background:var(--dk-panel-2);border-radius:6px;padding:8px 10px;max-height:120px;overflow:auto;white-space:pre-wrap}
.dk-gitem .dk-files{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.dk-gitem .dk-files a{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--dk-line-2);border-radius:6px;padding:3px 10px;font-size:12px;color:var(--dk-ink-2)!important;text-decoration:none}
.dk-gform{padding:14px 16px;display:grid;gap:8px;background:#FCFDFD}
.dk-gform .dk-row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.dk-gform label{font-size:12px;font-weight:700;color:var(--dk-ink-2)}
.dk-gform input[type=number]{width:90px;height:34px;border:1px solid var(--dk-line-2);border-radius:6px;padding:0 10px;font-size:14px;font-weight:700}
.dk-gform textarea{width:100%;min-height:62px;border:1px solid var(--dk-line-2);border-radius:6px;padding:7px 10px;font-size:13px;resize:vertical}
.dk-gform input:focus,.dk-gform textarea:focus{outline:none;border-color:var(--dk-teal);box-shadow:0 0 0 3px var(--dk-teal-soft)}

/* ملف الكورس: رأس + تبويبات */
.dk-rec{background:#fff;border:1px solid var(--dk-line);border-radius:12px;margin-bottom:18px;overflow:hidden;box-shadow:0 1px 2px rgba(16,24,40,.04)}
.dk-rec-top{display:flex;gap:16px;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;padding:16px 20px 12px;background:linear-gradient(180deg,#F3FAFB 0%,#fff 100%)}
.dk-rec-top h1{margin:0;font-size:22px;font-weight:800;line-height:1.4}
.dk-rec .dk-crumbs span{color:var(--dk-muted)}
.dk-rec-tags{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
.dk-rec-acts{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.dk-rec-facts{display:flex;flex-wrap:wrap;border-top:1px solid var(--dk-line)}
.dk-fact{flex:1 1 140px;display:flex;flex-direction:column;gap:1px;padding:10px 20px;border-inline-end:1px solid var(--dk-line);color:inherit!important;text-decoration:none}
.dk-fact:last-child{border-inline-end:0}
.dk-fact b{font-size:16px;font-weight:800}
.dk-fact b small{font-size:12px;font-weight:600;color:var(--dk-muted)}
.dk-fact b.dk-is-bad{color:var(--dk-bad)}
.dk-fact>span{font-size:12px;color:var(--dk-muted);font-weight:600}
a.dk-fact:hover{background:var(--dk-panel-2)}
.dk-ready-bar{display:flex;gap:4px;margin:6px 0 2px}
.dk-ready-bar i{flex:1;height:7px;border-radius:99px;background:#E6EBEF}
.dk-ready-bar i.is-done{background:var(--dk-teal)}
.dk-rtabs{display:flex;gap:2px;padding:0 12px;border-top:1px solid var(--dk-line);background:var(--dk-panel-2);overflow-x:auto}
.dk-rtabs a{position:relative;display:inline-flex;align-items:center;gap:7px;padding:11px 14px;color:var(--dk-ink-2)!important;font-weight:700;font-size:13.5px;text-decoration:none;white-space:nowrap;border-bottom:3px solid transparent}
.dk-rtabs a i{color:var(--dk-muted);font-size:13px}
.dk-rtabs a b{font-size:11px;font-weight:700;background:#E6EBEF;color:var(--dk-ink-2);border-radius:99px;padding:0 7px}
.dk-rtabs a:hover{color:var(--dk-ink)!important;background:#fff}
.dk-rtabs a.is-on{color:var(--dk-teal)!important;border-bottom-color:var(--dk-teal);background:#fff}
.dk-rtabs a.is-on i{color:var(--dk-teal)}
.dk-dot{width:7px;height:7px;border-radius:99px;background:#E08A00}

/* تنبيه وسط الصفحة */
.dk-callout{display:flex;align-items:center;gap:12px;padding:12px 16px;border:1px solid #F1D9A8;background:var(--dk-warn-soft);border-radius:10px}
.dk-callout>div{flex:1;min-width:0}
.dk-callout b{display:block;font-size:14px}
.dk-callout span{font-size:12.5px;color:var(--dk-ink-2)}
.dk-when{display:flex;flex-direction:column;align-items:center;justify-content:center;width:44px;height:44px;border-radius:8px;background:var(--dk-link-soft);color:var(--dk-link);line-height:1.1}
.dk-when b{font-size:16px;font-weight:800}
.dk-when small{font-size:10.5px;font-weight:700}

/* قايمة الجاهزية */
.dk-checks{list-style:none;margin:0;padding:6px 0}
.dk-checks li{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:10px;align-items:center;padding:9px 16px}
.dk-checks li>i{font-size:17px;color:#C5CED6}
.dk-checks li.is-done>i{color:var(--dk-teal)}
.dk-checks b{display:block;font-size:13.5px}
.dk-checks small{display:block;font-size:12px;color:var(--dk-muted)}
.dk-checks li.is-done b{color:var(--dk-ink-2)}
.dk-quick{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:12px 16px}
.dk-quick a{display:flex;align-items:center;gap:8px;padding:10px 12px;border:1px solid var(--dk-line);border-radius:8px;color:var(--dk-ink)!important;font-weight:700;font-size:13px;text-decoration:none}
.dk-quick a:hover{border-color:var(--dk-teal);background:#F4FAFB}
.dk-prog{display:block;height:6px;border-radius:99px;background:#E6EBEF;overflow:hidden}
.dk-prog i{display:block;height:100%;background:var(--dk-teal)}

/* فورم التوصيف */
.dk-form{display:grid;gap:14px;padding:16px}
.dk-field{display:grid;gap:5px}
.dk-form label{font-size:13px;font-weight:700;color:var(--dk-ink)}
.dk-field small{font-size:12px;color:var(--dk-muted)}
.dk-form input[type=text],.dk-form textarea,.dk-form select{width:100%;border:1px solid var(--dk-line-2);border-radius:8px;padding:9px 12px;font-size:14px;font-family:inherit;background:#fff;color:var(--dk-ink);line-height:1.6}
.dk-form textarea{resize:vertical}
.dk-form input:focus,.dk-form textarea:focus,.dk-form select:focus{outline:none;border-color:var(--dk-teal);box-shadow:0 0 0 3px var(--dk-teal-soft)}
.dk-savebar{position:sticky;bottom:0;display:flex;gap:12px;align-items:center;padding:12px 16px;background:#fff;border:1px solid var(--dk-line);border-radius:10px;box-shadow:0 -4px 14px rgba(30,40,51,.06);font-size:12.5px}
.dk-sticky{position:sticky;top:150px}
.dk-preview{padding:14px 16px;font-size:13px;color:var(--dk-ink-2)}
.dk-preview h3{margin:0 0 4px;font-size:16px;font-weight:800;color:var(--dk-ink)}
.dk-preview .dk-pv-hook{color:var(--dk-teal);font-weight:700;margin:0 0 8px}
.dk-preview ul{margin:4px 0 8px;padding-inline-start:18px}
.dk-pv-skills{display:flex;flex-wrap:wrap;gap:5px}
.dk-pv-skills span{font-size:11.5px;font-weight:700;padding:2px 9px;border-radius:99px;background:var(--dk-teal-soft);color:var(--dk-teal)}
.dk-note{margin:0;padding:9px 12px;border-radius:8px;background:var(--dk-link-soft);color:var(--dk-link);font-size:12.5px}

/* نافذة الطلب */
.dk-dlg{border:0;padding:0;border-radius:12px;width:min(520px,calc(100vw - 32px));box-shadow:0 20px 50px rgba(16,24,40,.25)}
.dk-dlg::backdrop{background:rgba(30,40,51,.45)}
.dk-dlg form{margin:0}
.dk-dlg-h{display:flex;align-items:center;gap:10px;padding:14px 16px;border-bottom:1px solid var(--dk-line)}
.dk-dlg-h h2{flex:1;margin:0;font-size:15px;font-weight:800}
.dk-dlg-h h2 small{display:block;font-size:12px;font-weight:500;color:var(--dk-muted)}
.dk-dlg-f{display:flex;gap:8px;padding:12px 16px;border-top:1px solid var(--dk-line);background:var(--dk-panel-2)}

/* صفحات الإنشاء والتعديل: رأس موحّد + جلد للفورم القديم (نفس الخانات والـ JS) */
.dk-fh{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:14px;align-items:center;padding:16px 20px;margin-bottom:16px;background:#fff;border:1px solid var(--dk-line);border-radius:12px;border-top:3px solid var(--dk-fh-c,var(--dk-teal))}
.dk-fh-lecture{--dk-fh-c:#1D4ED8;--dk-fh-soft:#E8EEFC} .dk-fh-assignment{--dk-fh-c:#B45309;--dk-fh-soft:#FDF1E2} .dk-fh-exam{--dk-fh-c:#9D174D;--dk-fh-soft:#FBE8F0}
.dk-fh-icon{width:46px;height:46px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:19px;background:var(--dk-fh-soft,var(--dk-teal-soft));color:var(--dk-fh-c,var(--dk-teal))}
.dk-fh h1{margin:0;font-size:20px;font-weight:800;line-height:1.4}
.dk-fh h1 small{display:block;font-size:13px;font-weight:600;color:var(--dk-muted)}
.dk-fh p{margin:2px 0 0;font-size:13px;color:var(--dk-muted)}
.dk-fh .dk-crumbs span{color:var(--dk-muted)}
.dk-fh-acts{display:flex;gap:8px;flex-wrap:wrap}
.dk-fh-after{grid-column:1/-1;display:flex;gap:8px;align-items:center;padding:8px 12px;border-radius:8px;background:var(--dk-panel-2);color:var(--dk-ink-2);font-size:12.5px;font-weight:600}
.dk-fh-after i{color:var(--dk-fh-c,var(--dk-teal))}

.dk-fp>div[class*="max-w-"],.dk-fp>.space-y-6{max-width:1040px;margin-inline:auto;padding:0!important}
.dk-fp form,.dk-fp .form-card,.dk-fp form.rounded-2xl,.dk-fp .rounded-2xl.bg-white,.dk-fp .rounded-xl.bg-white,.dk-fp .bg-white.rounded-xl{border-radius:12px!important;border-color:var(--dk-line)!important;box-shadow:none!important}
.dk-fp form h2,.dk-fp form h3.text-lg{font-size:15px!important;font-weight:800!important;color:var(--dk-ink)!important;border-bottom-color:var(--dk-line)!important;display:flex;align-items:center;gap:8px}
.dk-fp form h2 i,.dk-fp form h3 i{color:var(--dk-teal)!important}
.dk-fp label{color:var(--dk-ink)!important}
.dk-fp label.block{font-weight:700!important;font-size:13px!important}
.dk-fp input[type=text],.dk-fp input[type=url],.dk-fp input[type=number],.dk-fp input[type=email],.dk-fp input[type=date],.dk-fp input[type=time],.dk-fp input[type=datetime-local],.dk-fp select,.dk-fp textarea{border:1px solid var(--dk-line-2)!important;border-radius:8px!important;background:#fff!important;color:var(--dk-ink)!important;font-family:inherit;font-size:14px}
.dk-fp input:focus,.dk-fp select:focus,.dk-fp textarea:focus{outline:none!important;border-color:var(--dk-teal)!important;box-shadow:0 0 0 3px var(--dk-teal-soft)!important;--tw-ring-color:transparent!important}
.dk-fp input[type=checkbox],.dk-fp input[type=radio]{accent-color:var(--dk-teal)}
.dk-fp button[type=submit].bg-sky-600,.dk-fp button[type=submit].bg-sky-500,.dk-fp button[type=submit][class*="from-"],.dk-fp button[type=submit].bg-indigo-600,.dk-fp button[type=submit].bg-blue-600{background:var(--dk-teal)!important;background-image:none!important;color:#fff!important;border-radius:8px!important;box-shadow:none!important}
.dk-fp button[type=submit].bg-sky-600:hover,.dk-fp button[type=submit].bg-sky-500:hover{background:#0B6572!important}
.dk-fp a.bg-slate-100,.dk-fp a.bg-gray-500,.dk-fp a.bg-gray-200{background:#fff!important;color:var(--dk-ink-2)!important;border:1px solid var(--dk-line-2);border-radius:8px!important}
.dk-fp .bg-slate-50.border-t,.dk-fp form>div:last-child.border-t{position:sticky;bottom:0;z-index:5;background:#fff!important;box-shadow:0 -4px 14px rgba(30,40,51,.06)}
.dk-fp .platform-option.active{border-color:var(--dk-teal)!important;background:var(--dk-teal-soft)!important}
.dk-fp .text-sky-600,.dk-fp .text-sky-500{color:var(--dk-teal)!important}
.dk-fp .bg-sky-50{background:var(--dk-teal-soft)!important} .dk-fp .border-sky-200{border-color:#BFE3E8!important} .dk-fp .text-sky-800,.dk-fp .text-sky-700{color:#0B5E69!important}
@media (max-width:700px){.dk-fh{grid-template-columns:auto minmax(0,1fr)}.dk-fh-acts{grid-column:1/-1}}

/* ===== الدفعات (إدارة الطلاب) ===== */
.dk-cohorts{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:14px}
.dk-cohort{display:flex;flex-direction:column;background:#fff;border:1px solid var(--dk-line);border-radius:12px;color:inherit!important;text-decoration:none;overflow:hidden;transition:border-color .15s,box-shadow .15s}
.dk-cohort:hover{border-color:var(--dk-teal);box-shadow:0 4px 14px rgba(15,124,140,.08)}
.dk-cohort-top{padding:14px 16px;display:grid;gap:4px;background:linear-gradient(180deg,#F3FAFB,#fff)}
.dk-cohort-top b{font-size:16px;font-weight:800}
.dk-cohort-facts{display:grid;grid-template-columns:repeat(4,1fr);border-top:1px solid var(--dk-line)}
.dk-cohort-facts span{display:flex;flex-direction:column;align-items:center;padding:9px 4px;font-size:11.5px;color:var(--dk-muted);font-weight:600;border-inline-end:1px solid var(--dk-line)}
.dk-cohort-facts span:last-child{border-inline-end:0}
.dk-cohort-facts b{font-size:16px;color:var(--dk-ink);font-weight:800}
.dk-cohort-facts b.dk-is-bad{color:var(--dk-bad)}
.dk-meter{display:block;height:7px;border-radius:99px;background:#E6EBEF;overflow:hidden}
.dk-meter i{display:block;height:100%;border-radius:99px;background:var(--dk-teal)}
.dk-meter.is-warn i{background:#E08A00} .dk-meter.is-bad i{background:var(--dk-bad)}
.dk-teamtag{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:700;color:var(--c,#0F7C8C);background:color-mix(in srgb,var(--c,#0F7C8C) 10%,#fff);border:1px solid color-mix(in srgb,var(--c,#0F7C8C) 30%,#fff);border-radius:99px;padding:1px 10px;white-space:nowrap}
.dk-rank{width:28px;height:28px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:800;color:#fff;background:var(--c,#0F7C8C)}
.dk-neg{color:var(--dk-bad)!important} .dk-pos{color:var(--dk-good)!important}
.dk-row-alert td{background:#FFF8F7}
.dk-select{height:32px;border:1px solid var(--dk-line-2);border-radius:6px;padding:0 8px;background:#fff;font-size:13px;font-family:inherit}
.dk-rules{list-style:none;margin:0;padding:8px 16px}
.dk-rules li{display:flex;justify-content:space-between;gap:10px;padding:5px 0;font-size:13px;border-bottom:1px dashed var(--dk-line)}
.dk-rules li:last-child{border-bottom:0}
.dk-rules-w{border-top:1px solid var(--dk-line)}
.dk-rules-w li{justify-content:flex-start;align-items:flex-start}
.dk-rules-w li span:last-child{color:var(--dk-ink-2);font-size:12.5px}
.dk-teams{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.dk-team{background:#fff;border:1px solid var(--dk-line);border-top:4px solid var(--c,#0F7C8C);border-radius:12px;display:flex;flex-direction:column}
.dk-team-h{display:flex;flex-wrap:wrap;gap:6px;align-items:center;padding:10px 12px;border-bottom:1px solid var(--dk-line)}
.dk-team-h input[type=text]{flex:1 1 120px;min-width:0;border:1px solid transparent;border-radius:6px;padding:4px 8px;font-weight:800;font-size:15px;font-family:inherit}
.dk-team-h input[type=text]:hover,.dk-team-h input[type=text]:focus{border-color:var(--dk-line-2);outline:none}
.dk-team-lead{display:flex;align-items:center;gap:6px;flex:1 1 100%;font-size:12px;color:var(--dk-muted)}
.dk-team-lead i{color:#C98A00}
.dk-team-lead select{flex:1;height:30px;border:1px solid var(--dk-line-2);border-radius:6px;font-size:12.5px;font-family:inherit;background:#fff}
.dk-team ul{list-style:none;margin:0;padding:8px 12px;flex:1}
.dk-team li{display:flex;align-items:center;gap:6px;padding:4px 0;font-size:13px}
.dk-team li span:first-of-type{flex:1}
.dk-lead-ico{color:#C98A00;font-size:12px}
.dk-team-warn{margin:0 12px 8px;padding:6px 10px;border-radius:6px;background:var(--dk-warn-soft);color:var(--dk-warn);font-size:12px;font-weight:600}
.dk-team-del{padding:6px 12px 10px;margin:0}
.dk-att-bar{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;padding:12px 16px;margin-bottom:12px;background:#fff;border:1px solid var(--dk-line);border-radius:10px}
.dk-att-bar b{display:block;font-size:15px}
.dk-att-bar span{font-size:12.5px;color:var(--dk-muted)}
.dk-att-count{font-weight:700;color:var(--dk-ink-2)!important}
.dk-att-count span{font-weight:800}
.dk-att-tools{display:flex;flex-wrap:wrap;gap:6px;align-items:center;padding:10px 14px;border-bottom:1px solid var(--dk-line);background:var(--dk-panel-2);font-size:12.5px}
.dk-att-find{margin-inline-start:auto;height:32px;min-width:200px;border:1px solid var(--dk-line-2);border-radius:6px;padding:0 10px;font-family:inherit}
.dk-att-list{list-style:none;margin:0;padding:0}
.dk-att-list li{display:grid;grid-template-columns:minmax(180px,1fr) auto minmax(140px,220px);gap:12px;align-items:center;padding:9px 14px;border-bottom:1px solid var(--dk-line)}
.dk-att-list li:last-child{border-bottom:0}
.dk-att-who b{display:block;font-size:14px}
.dk-att-who>span{display:flex;gap:5px;flex-wrap:wrap;margin-top:2px}
.dk-att-opts{display:inline-flex;border:1px solid var(--dk-line-2);border-radius:8px;overflow:hidden}
.dk-att-o{position:relative;margin:0;cursor:pointer}
.dk-att-o input{position:absolute;opacity:0;pointer-events:none}
.dk-att-o span{display:inline-flex;align-items:center;gap:5px;padding:7px 11px;font-size:12.5px;font-weight:700;color:var(--dk-muted);border-inline-end:1px solid var(--dk-line);background:#fff;white-space:nowrap}
.dk-att-o:last-child span{border-inline-end:0}
.dk-att-o input:focus-visible+span{outline:2px solid var(--dk-teal);outline-offset:-2px}
.dk-att-present input:checked+span{background:var(--dk-good-soft);color:var(--dk-good)}
.dk-att-late input:checked+span{background:var(--dk-warn-soft);color:var(--dk-warn)}
.dk-att-absent input:checked+span{background:var(--dk-bad-soft);color:var(--dk-bad)}
.dk-att-excused input:checked+span{background:var(--dk-link-soft);color:var(--dk-link)}
.dk-att-note{height:32px;border:1px solid var(--dk-line);border-radius:6px;padding:0 8px;font-size:12.5px;font-family:inherit;min-width:0}
.dk-att .dk-savebar{margin-top:12px}
.dk-modes{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.dk-mode{position:relative;cursor:pointer;margin:0}
.dk-mode input{position:absolute;opacity:0}
.dk-mode>span{display:grid;gap:2px;padding:12px;border:1.5px solid var(--dk-line-2);border-radius:10px;height:100%}
.dk-mode>span i{font-size:17px;color:var(--dk-muted)}
.dk-mode b{font-size:14px} .dk-mode small{font-size:12px;color:var(--dk-muted)}
.dk-mode input:checked+span{border-color:var(--dk-teal);background:var(--dk-teal-soft)}
.dk-mode input:checked+span i{color:var(--dk-teal)}
.dk-mode input:focus-visible+span{outline:2px solid var(--dk-teal)}
.dk-mode.is-off{opacity:.55;cursor:not-allowed}
.dk-modes-sm .dk-mode>span{padding:8px 10px}
.dk-taskhead{background:#fff;border:1px solid var(--dk-line);border-radius:10px;padding:14px 16px;margin-bottom:12px}
.dk-taskhead h2{margin:6px 0 2px;font-size:18px;font-weight:800}
.dk-taskhead p{margin:8px 0 0;font-size:13px;color:var(--dk-ink-2);white-space:pre-line}
.dk-excl{border:1px dashed var(--dk-line-2);border-radius:8px;padding:8px 10px;margin:0;display:flex;flex-wrap:wrap;gap:4px 12px}
.dk-excl legend{font-size:12px;font-weight:700;padding:0 4px}
.dk-excl label{font-size:13px;font-weight:600;display:flex;gap:5px;align-items:center}
.dk-stud{display:flex;flex-wrap:wrap;gap:14px;align-items:center;justify-content:space-between;background:#fff;border:1px solid var(--dk-line);border-radius:12px;padding:14px 18px;margin-bottom:14px}
.dk-stud-id{display:flex;gap:12px;align-items:center}
.dk-stud-id h2{margin:0 0 4px;font-size:18px;font-weight:800}
.dk-stud-score{min-width:200px;display:grid;gap:3px}
.dk-stud-score b{font-size:28px;font-weight:800;line-height:1}
.dk-stud-score.is-bad b{color:var(--dk-bad)} .dk-stud-score.is-warn b{color:#B26B00} .dk-stud-score.is-good b{color:var(--dk-teal)}
.dk-stud-score>span{font-size:12px;color:var(--dk-muted);font-weight:600}
.dk-matrix th,.dk-matrix td{text-align:center;padding:7px 8px}
.dk-matrix th:first-child,.dk-matrix td:first-child{text-align:start;position:sticky;inset-inline-start:0;background:#fff;z-index:1;white-space:nowrap}
.dk-mx{font-weight:800;font-size:12.5px;color:#B5BEC7}
.dk-mx-p{background:var(--dk-good-soft);color:var(--dk-good)} .dk-mx-l{background:var(--dk-warn-soft);color:var(--dk-warn)}
.dk-mx-a{background:var(--dk-bad-soft);color:var(--dk-bad)} .dk-mx-e{background:var(--dk-link-soft);color:var(--dk-link)}
@media (max-width:900px){.dk-att-list li{grid-template-columns:1fr}.dk-att-opts{width:100%}.dk-att-o{flex:1}.dk-att-o span{justify-content:center;width:100%}.dk-modes{grid-template-columns:1fr}.dk-att-find{min-width:0;flex:1}}

@media (max-width:1200px){.dk-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:900px){.dk-grid{grid-template-columns:1fr!important}.dk-sticky{position:static}.dk-fact{flex-basis:45%}.dk-search{display:none}.dk-page{padding:14px 12px 48px}.dk-uname{display:none}.dk-gname{display:none}.dk-rbtn{min-width:58px;font-size:11.5px}.dk-gitem{grid-template-columns:1fr}.dk-gitem .dk-ginfo{border-inline-end:0;border-bottom:1px solid var(--dk-line)}}
@media (max-width:600px){.dk-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.dk-brand small{display:none}.dk-h1row h1{font-size:19px}.dk-filters input[type=search]{min-width:0;flex:1}}
</style>
