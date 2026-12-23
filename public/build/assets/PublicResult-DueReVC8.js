import{r as h,w as y,q as i,I as c,E as v,U as R,B as w,y as u,C as k,u as r,S as z,G as l,Q as m,p as a,F as f,A as S,x as q,a1 as V,R as C,c as j,M as N,z as M}from"./index-BOubW6B2.js";import{_ as U}from"./AcademicTranscript-BzKe5kTE.js";import{_ as E}from"./PageStyle-DonRB0oe.js";import I from"./Theme4Academic-COs3q71c.js";const P=`.pr-panel {\r
    background: #fff;\r
    padding: 18px 14px 24px;\r
    margin: 10px 0 24px;\r
    box-shadow: #000 0 0 3px;\r
}\r
\r
.pr-heading {\r
    margin: 0 0 6px;\r
    padding-bottom: 14px;\r
    text-align: center;\r
    font-size: 26px;\r
    font-weight: 700;\r
    color: #0b3d6e;\r
    font-family: 'Siyam Rupali', Arial, sans-serif;\r
    position: relative;\r
}\r
\r
.pr-heading::after {\r
    content: "";\r
    position: absolute;\r
    left: 50%;\r
    bottom: 0;\r
    width: 120px;\r
    height: 2px;\r
    background: #f15a22;\r
    transform: translateX(-50%);\r
}\r
\r
.pr-heading::before {\r
    content: "◆◆";\r
    position: absolute;\r
    left: 50%;\r
    bottom: -7px;\r
    transform: translateX(-50%);\r
    color: #f15a22;\r
    font-size: 10px;\r
    letter-spacing: 1px;\r
    line-height: 1;\r
    background: #fff;\r
    padding: 0 6px;\r
    z-index: 1;\r
}\r
\r
.pr-sub {\r
    text-align: center;\r
    color: #6b7785;\r
    font-size: 14px;\r
    margin: 18px 0 16px;\r
}\r
\r
.pr-filter {\r
    display: grid;\r
    grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr) auto;\r
    gap: 12px;\r
    align-items: end;\r
    background: #f4f8fb;\r
    border: 1px solid #d7dee7;\r
    border-radius: 4px;\r
    padding: 14px;\r
    margin-bottom: 16px;\r
}\r
\r
.pr-field {\r
    display: flex;\r
    flex-direction: column;\r
    gap: 5px;\r
    margin: 0;\r
    font-size: 13px;\r
    font-weight: 600;\r
    color: #334;\r
}\r
\r
.pr-field input,\r
.pr-field select {\r
    height: 38px;\r
    padding: 0 10px;\r
    border: 1px solid #c5d0dc;\r
    border-radius: 4px;\r
    background: #fff;\r
    font-size: 14px;\r
    font-weight: 400;\r
}\r
\r
.pr-field input:focus,\r
.pr-field select:focus {\r
    outline: none;\r
    border-color: #0b3d6e;\r
    box-shadow: 0 0 0 2px rgba(11, 61, 110, 0.12);\r
}\r
\r
.pr-filter-actions {\r
    display: flex;\r
    gap: 8px;\r
}\r
\r
.pr-btn {\r
    height: 38px;\r
    padding: 0 14px;\r
    border: 1px solid #c5d0dc;\r
    border-radius: 4px;\r
    background: #fff;\r
    color: #0b3d6e;\r
    font-size: 13px;\r
    font-weight: 700;\r
    cursor: pointer;\r
    white-space: nowrap;\r
}\r
\r
.pr-btn--primary {\r
    background: #0b3d6e;\r
    border-color: #0b3d6e;\r
    color: #fff;\r
}\r
\r
.pr-btn--primary:hover {\r
    background: #072a4d;\r
}\r
\r
.pr-alert {\r
    background: #fdecea;\r
    border: 1px solid #f5c6c0;\r
    color: #c0392b;\r
    padding: 12px 14px;\r
    margin: 0 0 14px;\r
    font-size: 14px;\r
    font-weight: 600;\r
    text-align: center;\r
}\r
\r
.pr-hint {\r
    text-align: center;\r
    color: #6b7785;\r
    font-size: 13px;\r
    margin: 8px 0 0;\r
    background: #f8fafc;\r
    border: 1px dashed #c5d0dc;\r
    padding: 20px 12px;\r
}\r
\r
.pr-sheet {\r
    display: flex;\r
    flex-direction: column;\r
    align-items: center;\r
    gap: 14px;\r
    overflow-x: auto;\r
    border: none;\r
    padding: 0;\r
    background: transparent;\r
}\r
\r
.pr-sheet-top {\r
    display: flex;\r
    flex-wrap: wrap;\r
    justify-content: space-between;\r
    gap: 16px;\r
    margin-bottom: 14px;\r
    padding-bottom: 14px;\r
    border-bottom: 1px dashed #d7dee7;\r
}\r
\r
.pr-exam-label {\r
    margin: 0 0 4px;\r
    font-size: 12px;\r
    font-weight: 700;\r
    color: #f15a22;\r
}\r
\r
.pr-sheet-top h2 {\r
    margin: 0 0 10px;\r
    font-size: 20px;\r
    font-weight: 700;\r
    color: #0b3d6e;\r
    font-family: 'Siyam Rupali', Arial, sans-serif;\r
}\r
\r
.pr-meta {\r
    list-style: none;\r
    margin: 0;\r
    padding: 0;\r
    display: flex;\r
    flex-wrap: wrap;\r
    gap: 8px 16px;\r
}\r
\r
.pr-meta li {\r
    display: flex;\r
    gap: 6px;\r
    align-items: baseline;\r
    font-size: 13px;\r
}\r
\r
.pr-meta span {\r
    color: #6b7785;\r
    font-weight: 600;\r
}\r
\r
.pr-meta strong {\r
    color: #222;\r
}\r
\r
.pr-summary {\r
    min-width: 150px;\r
    padding: 12px 14px;\r
    border-radius: 4px;\r
    text-align: center;\r
    border: 1px solid transparent;\r
}\r
\r
.pr-summary.is-pass {\r
    background: #e8f7ee;\r
    border-color: #b7e0c4;\r
}\r
\r
.pr-summary.is-fail {\r
    background: #fdecea;\r
    border-color: #f5c6c0;\r
}\r
\r
.pr-summary-badge {\r
    display: inline-block;\r
    font-size: 12px;\r
    font-weight: 800;\r
    margin-bottom: 4px;\r
}\r
\r
.pr-summary.is-pass .pr-summary-badge { color: #1a7a3c; }\r
.pr-summary.is-fail .pr-summary-badge { color: #c0392b; }\r
\r
.pr-gpa small {\r
    display: block;\r
    font-size: 11px;\r
    font-weight: 700;\r
    color: #6b7785;\r
}\r
\r
.pr-gpa strong {\r
    display: block;\r
    font-size: 28px;\r
    line-height: 1.1;\r
    font-weight: 800;\r
    color: #0b3d6e;\r
}\r
\r
.pr-total {\r
    margin: 6px 0 0;\r
    font-size: 12px;\r
    color: #445;\r
}\r
\r
.pr-table-wrap {\r
    overflow-x: auto;\r
}\r
\r
.pr-table {\r
    width: 100%;\r
    border-collapse: collapse;\r
    font-size: 14px;\r
    margin: 0;\r
}\r
\r
.pr-table th,\r
.pr-table td {\r
    border: 1px solid #cfcfcf;\r
    padding: 8px 10px;\r
    text-align: center;\r
    vertical-align: middle;\r
    height: 46px;\r
}\r
\r
.pr-table thead th {\r
    background: #0b3d6e;\r
    color: #fff;\r
    font-weight: 700;\r
}\r
\r
.pr-table tbody tr:nth-child(even) td {\r
    background: #f9fbfd;\r
}\r
\r
.pr-subject {\r
    text-align: left !important;\r
    font-weight: 600;\r
    color: #0b3d6e;\r
}\r
\r
.pr-grade {\r
    display: inline-block;\r
    min-width: 36px;\r
    padding: 2px 8px;\r
    border-radius: 3px;\r
    background: #eef5fb;\r
    color: #0b3d6e;\r
    font-weight: 800;\r
    font-size: 12px;\r
}\r
\r
.pr-actions {\r
    display: flex;\r
    justify-content: flex-end;\r
    gap: 8px;\r
    margin-top: 14px;\r
}\r
\r
@media (max-width: 720px) {\r
    .pr-filter {\r
        grid-template-columns: 1fr;\r
    }\r
\r
    .pr-filter-actions {\r
        width: 100%;\r
    }\r
\r
    .pr-filter-actions .pr-btn {\r
        flex: 1;\r
    }\r
\r
    .pr-heading {\r
        font-size: 22px;\r
    }\r
\r
    .pr-summary {\r
        width: 100%;\r
    }\r
}\r
\r
@media print {\r
    @page {\r
        size: A4 portrait;\r
        margin: 0;\r
    }\r
\r
    html,\r
    body {\r
        width: 210mm !important;\r
        height: 297mm !important;\r
        margin: 0 !important;\r
        padding: 0 !important;\r
        overflow: hidden !important;\r
        background: #fff !important;\r
    }\r
\r
    .banerZone,\r
    .menuSection,\r
    .desktop-header-menu-section,\r
    .mobile-header-menu-section,\r
    .site-footer,\r
    .app-tabbar,\r
    .bubble-chat,\r
    .app-backdrop,\r
    .pr-heading,\r
    .pr-sub,\r
    .pr-filter,\r
    .pr-actions,\r
    .pr-alert,\r
    .pr-hint {\r
        display: none !important;\r
    }\r
\r
    .wrapperSection,\r
    .content,\r
    .container,\r
    .pr-panel,\r
    .pr-sheet {\r
        display: block !important;\r
        width: 210mm !important;\r
        height: 297mm !important;\r
        max-height: 297mm !important;\r
        margin: 0 !important;\r
        padding: 0 !important;\r
        overflow: hidden !important;\r
        box-shadow: none !important;\r
        background: #fff !important;\r
        border: 0 !important;\r
    }\r
}\r
`,T={class:"row"},$={class:"col-md-6 mb-sm"},D={class:"form-group t4-form-group"},F=["value"],X={class:"col-md-6 mb-sm"},G={class:"form-group t4-form-group"},L={key:0,class:"t4-academic-result"},O={class:"pr-sheet"},Q={key:2,class:"content container"},Z={class:"apply-panel"},H={class:"apply-section"},J={class:"apply-grid"},K={class:"apply-field"},W=["value"],Y={class:"apply-field"},_={key:0,class:"apply-global-error"},rr={key:1,class:"pr-sheet"},nr={key:2,class:"pr-hint"},or={__name:"PublicResult",props:{title:String,exams:{type:Array,required:!0},exam_id:{type:[Number,String,null],default:null},uid:{type:String,default:""},sheet:{type:Object,default:null}},setup(e){const p=e,A=M(),b=j(()=>A.props.web?.design==="4"),o=h(p.exam_id??""),s=h(p.uid??"");y(()=>p.exam_id,d=>{o.value=d??""}),y(()=>p.uid,d=>{s.value=d??""});function x(){N.get("/results/public",{exam_id:o.value||void 0,uid:s.value.trim()||void 0},{preserveScroll:!0,replace:!0})}function B(){N.get("/results/public",{exam_id:o.value||void 0},{preserveScroll:!0,replace:!0})}function g(){window.print()}return(d,n)=>(a(),i(f,null,[c(v(R),{title:e.title||"পাবলিক ফলাফল"},null,8,["title"]),b.value?u("",!0):(a(),w(E,{key:0,css:v(P)},null,8,["css"])),b.value?(a(),w(I,{key:1,title:e.title||"পরীক্ষার রেজাল্ট",error:e.uid&&!e.sheet?"এই আইডির জন্য প্রকাশিত কোনো ফলাফল পাওয়া যায়নি।":""},{result:k(()=>[e.sheet?.transcript?(a(),i("div",L,[r("button",{type:"button",class:"btn btn-1",onClick:g},[...n[8]||(n[8]=[r("i",{class:"las la-print","aria-hidden":"true"},null,-1),l(" Print ",-1)])]),r("div",O,[c(U,{transcript:e.sheet.transcript},null,8,["transcript"])])])):u("",!0)]),default:k(()=>[r("form",{class:"printIn t4-academic-form",onSubmit:z(x,["prevent"])},[r("div",T,[r("div",$,[r("div",D,[n[5]||(n[5]=r("label",{class:"control-label"},[l("Exam "),r("span",{class:"required"},"*")],-1)),m(r("select",{"onUpdate:modelValue":n[0]||(n[0]=t=>o.value=t),class:"form-control",required:""},[n[4]||(n[4]=r("option",{disabled:"",value:""},"Select",-1)),(a(!0),i(f,null,S(e.exams,t=>(a(),i("option",{key:t.id,value:t.id},q(t.name),9,F))),128))],512),[[V,o.value]])])]),r("div",X,[r("div",G,[n[6]||(n[6]=r("label",{class:"control-label"},[l("Register No "),r("span",{class:"required"},"*")],-1)),m(r("input",{"onUpdate:modelValue":n[1]||(n[1]=t=>s.value=t),type:"text",class:"form-control",autocomplete:"off",placeholder:"স্টুডেন্ট আইডি",required:""},null,512),[[C,s.value]])])])]),n[7]||(n[7]=r("button",{type:"submit",class:"btn btn-1"},[r("i",{class:"las la-plus-circle","aria-hidden":"true"}),l(" Submit ")],-1))],32)]),_:1},8,["title","error"])):(a(),i("div",Q,[r("div",Z,[n[16]||(n[16]=r("h1",{class:"apply-heading"},"পরীক্ষার রেজাল্ট",-1)),n[17]||(n[17]=r("p",{class:"apply-sub"},"পরীক্ষা ও রেজিস্টার নম্বর দিয়ে ফলাফল দেখুন।",-1)),r("form",{class:"apply-form",onSubmit:z(x,["prevent"])},[r("section",H,[n[12]||(n[12]=r("h2",{class:"apply-section-title"},"ফলাফল খুঁজুন",-1)),r("div",J,[r("label",K,[n[10]||(n[10]=r("span",null,[l("পরীক্ষা "),r("em",null,"*")],-1)),m(r("select",{"onUpdate:modelValue":n[2]||(n[2]=t=>o.value=t),required:""},[n[9]||(n[9]=r("option",{disabled:"",value:""},"পরীক্ষা নির্বাচন করুন",-1)),(a(!0),i(f,null,S(e.exams,t=>(a(),i("option",{key:t.id,value:t.id},q(t.name),9,W))),128))],512),[[V,o.value]])]),r("label",Y,[n[11]||(n[11]=r("span",null,[l("রেজিস্টার নম্বর "),r("em",null,"*")],-1)),m(r("input",{"onUpdate:modelValue":n[3]||(n[3]=t=>s.value=t),type:"text",autocomplete:"off",placeholder:"স্টুডেন্ট আইডি",required:""},null,512),[[C,s.value]])])])]),r("div",{class:"apply-actions"},[n[14]||(n[14]=r("p",{class:"apply-note"},[r("em",null,"*"),l(" চিহ্নিত ঘরগুলো আবশ্যক")],-1)),r("span",null,[r("button",{type:"button",class:"apply-submit apply-submit--ghost",onClick:B},"রিসেট"),n[13]||(n[13]=r("button",{type:"submit",class:"apply-submit"},"ফলাফল দেখুন",-1))])])],32),e.uid&&!e.sheet?(a(),i("p",_,"এই আইডির জন্য প্রকাশিত কোনো ফলাফল পাওয়া যায়নি।")):u("",!0),e.sheet?.transcript?(a(),i("section",rr,[c(U,{transcript:e.sheet.transcript},null,8,["transcript"]),r("div",{class:"apply-actions"},[n[15]||(n[15]=r("span",null,null,-1)),r("button",{type:"button",class:"apply-submit",onClick:g},"প্রিন্ট")])])):e.uid?u("",!0):(a(),i("p",nr,"পরীক্ষা ও স্টুডেন্ট আইডি দিয়ে ফলাফল খুঁজুন।"))])]))],64))}};export{or as default};
