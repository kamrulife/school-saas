import{w as X,B as q,ab as G,Y as H,q as l,I as M,E as j,U as Q,u as n,x as o,G as k,Q as _,R as B,a1 as A,F as x,A as D,C as N,y as h,v as Y,c as a,r as u,p as i,z as J}from"./index-BOubW6B2.js";import{_ as K}from"./PageStyle-DonRB0oe.js";import{_ as T}from"./site-B1Ecj0wH.js";import O from"./Theme4Notices-D9g-OtEM.js";const W=`/* Notice board — full-width professional layout */
.notices-panel {
    background: #fff;
    padding: 18px 16px 24px;
    margin: 12px 0 28px;
    box-shadow: #000 0 0 3px;
}

.notices-heading {
    margin: 0 0 18px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 26px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.notices-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.notices-heading::before {
    content: "◆◆";
    position: absolute;
    left: 50%;
    bottom: -7px;
    transform: translateX(-50%);
    color: #f15a22;
    font-size: 10px;
    letter-spacing: 1px;
    line-height: 1;
    background: #fff;
    padding: 0 6px;
    z-index: 1;
}

.notices-filter {
    border: 1px solid #d7dee7;
    background: #f7fafc;
    border-radius: 4px;
    padding: 14px;
    margin: 18px 0 14px;
}

.notices-filter-title {
    font-weight: 700;
    color: #0b3d6e;
    margin-bottom: 12px;
    font-size: 14px;
}

.notices-filter-title .notice-icon {
    margin-right: 6px;
    color: #f15a22;
    vertical-align: -2px;
}

.notices-filter-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr)) auto;
    gap: 12px;
    align-items: end;
}

.notices-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin: 0;
    font-size: 13px;
    color: #445;
    font-weight: 600;
}

.notices-field input,
.notices-field select,
.notices-perpage select {
    height: 38px;
    padding: 0 10px;
    border: 1px solid #c5d0dc;
    border-radius: 4px;
    background: #fff;
    font-size: 13px;
    font-weight: 400;
    color: #222;
}

.notices-field input:focus,
.notices-field select:focus,
.notices-perpage select:focus {
    outline: none;
    border-color: #0b3d6e;
    box-shadow: 0 0 0 2px rgba(11, 61, 110, 0.12);
}

.notices-filter-actions {
    display: flex;
    align-items: flex-end;
}

.notices-btn {
    height: 38px;
    padding: 0 14px;
    border: none;
    border-radius: 4px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}

.notices-btn--clear {
    background: #c0392b;
    color: #fff;
}

.notices-btn--clear:hover {
    background: #a93226;
}

.notices-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 12px;
}

.notices-meta {
    margin: 0;
    color: #5a6775;
    font-size: 13px;
}

.notices-perpage {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    color: #445;
}

.notices-table-wrap {
    overflow-x: auto;
}

.notices-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    font-size: 14px;
    margin: 0;
}

.notices-table th,
.notices-table td {
    border: 1px solid #cfcfcf;
    padding: 8px 10px;
    text-align: center;
    vertical-align: middle;
    height: 48px;
}

.notices-table thead th {
    background: #0b3d6e;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
    height: 42px;
}

.notices-table tbody td {
    color: #222;
    background: #fff;
}

.notices-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}

.notices-table tbody tr:hover td {
    background: #eef5fb;
}

.notices-table .col-title {
    text-align: left;
}

.notices-table .col-title a {
    color: #0b3d6e;
    text-decoration: none;
    font-weight: 600;
}

.notices-table .col-title a:hover {
    color: #f15a22;
    text-decoration: underline;
}

.notices-table .col-sl { width: 56px; }
.notices-table .col-cat { width: 120px; }
.notices-table .col-date { width: 130px; white-space: nowrap; }
.notices-table .col-view { width: 90px; }
.notices-table .col-dl { width: 70px; }

.notices-badge {
    display: inline-block;
    background: #e8eef5;
    color: #0b3d6e;
    padding: 3px 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
}

.notice-icon {
    width: 14px;
    height: 14px;
    flex: none;
}

.notices-dl .notice-icon {
    width: 16px;
    height: 16px;
}

.notices-view {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    height: 30px;
    padding: 0 10px;
    border-radius: 4px;
    background: #0b3d6e;
    color: #fff !important;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}

.notices-view:hover {
    background: #072a4d;
    color: #fff !important;
}

.notices-dl {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 4px;
    background: #fdecea;
    color: #c0392b !important;
    text-decoration: none;
}

.notices-dl:hover {
    background: #c0392b;
    color: #fff !important;
}

.notices-dl--off {
    background: #f1f3f5;
    color: #99a !important;
    cursor: default;
}

.notices-empty {
    color: #6b7785;
    height: auto !important;
    padding: 28px 12px !important;
    font-style: italic;
}

.notices-pager {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 6px;
    margin-top: 16px;
}

.notices-pager-btn,
.notices-pager-num {
    min-width: 34px;
    height: 34px;
    padding: 0 10px;
    border: 1px solid #c5d0dc;
    border-radius: 3px;
    background: #fff;
    color: #0b3d6e;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.notices-pager-btn:hover:not(:disabled),
.notices-pager-num:hover {
    background: #eef5fb;
    border-color: #0b3d6e;
}

.notices-pager-num.active {
    background: #0b3d6e;
    border-color: #0b3d6e;
    color: #fff;
}

.notices-pager-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.notices-pager-dots {
    color: #889;
    padding: 0 2px;
}

@media (max-width: 991px) {
    .notices-filter-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .notices-filter-actions {
        grid-column: 1 / -1;
    }

    .notices-btn--clear {
        width: 100%;
    }
}

@media (max-width: 575px) {
    .notices-heading {
        font-size: 22px;
    }

    .notices-filter-grid {
        grid-template-columns: 1fr;
    }

    .notices-table {
        font-size: 12px;
    }
}
`,Z={class:"content container"},nn={class:"notices-panel"},en={class:"notices-heading"},tn={class:"notices-filter"},on={class:"notices-filter-grid"},ln={class:"notices-field"},sn={class:"notices-field"},an=["value"],rn={class:"notices-field"},cn={class:"notices-field"},dn={class:"notices-toolbar"},pn={class:"notices-meta"},un={class:"notices-perpage"},fn={class:"notices-table"},gn={class:"col-sl"},bn={class:"col-cat"},vn={class:"col-date"},xn={class:"col-view"},hn={class:"col-sl"},mn={class:"col-title"},wn={class:"col-cat"},yn={key:0,class:"notices-badge"},kn={key:1},_n={class:"col-date"},zn={class:"col-view"},Cn={class:"col-dl"},Vn=["href","download"],Mn={key:1,class:"notices-dl notices-dl--off",title:"PDF নেই"},Bn={key:0},Dn={key:0,class:"notices-pager","aria-label":"পেজিনেশন"},Pn=["disabled"],Un={key:0,class:"notices-pager-dots"},$n=["onClick"],jn={key:0,class:"notices-pager-dots"},An=["disabled"],Ln={__name:"Notices",props:{title:String,notices:Array,categories:Array},setup(z){const P=z,U=a(()=>J().props.web?.design),f=a(()=>U.value==="3"),F=a(()=>U.value==="4"),m=u(""),g=u(""),b=u(""),v=u(""),r=u(20),s=u(1),$=u(null),c=a(()=>{const p=m.value.toLowerCase();return P.notices.filter(e=>e.title.toLowerCase().includes(p)&&(!g.value||e.category===g.value)&&(!b.value||e.date&&e.date>=b.value)&&(!v.value||e.date&&e.date<=v.value))});X([m,g,b,v,r],()=>s.value=1);const d=a(()=>Math.max(1,Math.ceil(c.value.length/r.value)||1)),S=a(()=>c.value.slice((s.value-1)*r.value,s.value*r.value)),C=a(()=>(s.value-1)*r.value),L=a(()=>c.value.length?C.value+1:0),E=a(()=>Math.min(C.value+r.value,c.value.length)),w=a(()=>{let e=Math.max(1,s.value-Math.floor(3.5));const t=Math.min(d.value,e+7-1);return t-e<6&&(e=Math.max(1,t-7+1)),{first:e,last:t,list:Array.from({length:t-e+1},(V,R)=>e+R)}});function y(p){p<1||p>d.value||(s.value=p,$.value?.scrollIntoView({behavior:"smooth",block:"start"}))}function I(){m.value="",g.value="",b.value="",v.value=""}return(p,e)=>F.value?(i(),q(O,G(H({key:0},P)),null,16)):(i(),l(x,{key:1},[M(j(Q),{title:z.title},null,8,["title"]),M(K,{css:j(W)},null,8,["css"]),n("div",Z,[n("div",nn,[n("h1",en,o(z.title||"বিজ্ঞপ্তি"),1),n("div",tn,[e[15]||(e[15]=n("div",{class:"notices-filter-title"},[n("svg",{class:"notice-icon",viewBox:"0 0 24 24",fill:"none",stroke:"currentColor","stroke-width":"2","stroke-linecap":"round","stroke-linejoin":"round","aria-hidden":"true"},[n("polygon",{points:"22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"})]),k(" ফিল্টার")],-1)),n("div",on,[n("label",ln,[e[9]||(e[9]=n("span",null,"শিরোনামে খুঁজুন",-1)),_(n("input",{"onUpdate:modelValue":e[0]||(e[0]=t=>m.value=t),type:"search",placeholder:"বিজ্ঞপ্তির শিরোনাম লিখুন..."},null,512),[[B,m.value]])]),n("label",sn,[e[11]||(e[11]=n("span",null,"ক্যাটাগরি",-1)),_(n("select",{"onUpdate:modelValue":e[1]||(e[1]=t=>g.value=t)},[e[10]||(e[10]=n("option",{value:""},"সব ক্যাটাগরি",-1)),(i(!0),l(x,null,D(z.categories,t=>(i(),l("option",{key:t,value:t},o(t),9,an))),128))],512),[[A,g.value]])]),n("label",rn,[e[12]||(e[12]=n("span",null,"শুরুর তারিখ",-1)),_(n("input",{"onUpdate:modelValue":e[2]||(e[2]=t=>b.value=t),type:"date"},null,512),[[B,b.value]])]),n("label",cn,[e[13]||(e[13]=n("span",null,"শেষ তারিখ",-1)),_(n("input",{"onUpdate:modelValue":e[3]||(e[3]=t=>v.value=t),type:"date"},null,512),[[B,v.value]])]),n("div",{class:"notices-filter-actions"},[n("button",{type:"button",class:"notices-btn notices-btn--clear",onClick:I},[...e[14]||(e[14]=[n("svg",{class:"notice-icon",viewBox:"0 0 24 24",fill:"none",stroke:"currentColor","stroke-width":"2","stroke-linecap":"round","aria-hidden":"true"},[n("line",{x1:"18",y1:"6",x2:"6",y2:"18"}),n("line",{x1:"6",y1:"6",x2:"18",y2:"18"})],-1),k(" ফিল্টার মুছুন ",-1)])])])])]),n("div",dn,[n("p",pn,"মোট "+o(c.value.length)+" টি · দেখানো হচ্ছে "+o(L.value)+"–"+o(E.value)+" · পৃষ্ঠা "+o(c.value.length?s.value:0),1),n("label",un,[e[17]||(e[17]=k(" প্রতি পৃষ্ঠায় ",-1)),_(n("select",{"onUpdate:modelValue":e[4]||(e[4]=t=>r.value=t)},[...e[16]||(e[16]=[n("option",{value:10},"১০টি",-1),n("option",{value:20},"২০টি",-1),n("option",{value:50},"৫০টি",-1),n("option",{value:100},"১০০টি",-1)])],512),[[A,r.value,void 0,{number:!0}]])])]),n("div",{ref_key:"table",ref:$,class:"notices-table-wrap"},[n("table",fn,[n("thead",null,[n("tr",null,[n("th",gn,o(f.value?"ক্রমিক":"SL."),1),n("th",null,o(f.value?"শিরোনাম":"Title"),1),n("th",bn,o(f.value?"ক্যাটাগরি":"Category"),1),n("th",vn,o(f.value?"তারিখ":"Post Date"),1),n("th",xn,o(f.value?"দেখুন":"View"),1),e[18]||(e[18]=n("th",{class:"col-dl"},"PDF",-1))])]),n("tbody",null,[(i(!0),l(x,null,D(S.value,(t,V)=>(i(),l("tr",{key:C.value+V},[n("td",hn,o(C.value+V+1),1),n("td",mn,[M(T,{href:t.viewUrl},{default:N(()=>[k(o(t.title),1)]),_:2},1032,["href"])]),n("td",wn,[t.category?(i(),l("span",yn,o(t.category),1)):(i(),l("span",kn,"—"))]),n("td",_n,o(t.displayDate||"—"),1),n("td",zn,[M(T,{class:"notices-view",href:t.viewUrl,title:"বিস্তারিত দেখুন"},{default:N(()=>[e[19]||(e[19]=n("svg",{class:"notice-icon",viewBox:"0 0 24 24",fill:"none",stroke:"currentColor","stroke-width":"2","stroke-linecap":"round","stroke-linejoin":"round","aria-hidden":"true"},[n("path",{d:"M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"}),n("circle",{cx:"12",cy:"12",r:"3"})],-1)),k(" "+o(f.value?"বিস্তারিত":"View"),1)]),_:1},8,["href"])]),n("td",Cn,[t.file?(i(),l("a",{key:0,class:"notices-dl",href:t.file,target:"_blank",rel:"noopener",download:t.title+".pdf",title:"PDF দেখুন / ডাউনলোড"},[...e[20]||(e[20]=[n("svg",{class:"notice-icon",viewBox:"0 0 24 24",fill:"none",stroke:"currentColor","stroke-width":"2","stroke-linecap":"round","stroke-linejoin":"round","aria-hidden":"true"},[n("path",{d:"M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"}),n("polyline",{points:"14 2 14 8 20 8"})],-1)])],8,Vn)):(i(),l("span",Mn,"—"))])]))),128)),c.value.length?h("",!0):(i(),l("tr",Bn,[...e[21]||(e[21]=[n("td",{colspan:"6",class:"notices-empty"},"কোনো বিজ্ঞপ্তি পাওয়া যায়নি। অনুগ্রহ করে ফিল্টার পরিবর্তন করুন।",-1)])]))])])],512),c.value.length>r.value?(i(),l("nav",Dn,[n("button",{type:"button",class:"notices-pager-btn",disabled:s.value<=1,onClick:e[5]||(e[5]=t=>y(s.value-1))},"‹ পূর্ববর্তী",8,Pn),w.value.first>1?(i(),l(x,{key:0},[n("button",{type:"button",class:"notices-pager-num",onClick:e[6]||(e[6]=t=>y(1))},"1"),w.value.first>2?(i(),l("span",Un,"…")):h("",!0)],64)):h("",!0),(i(!0),l(x,null,D(w.value.list,t=>(i(),l("button",{key:t,type:"button",class:Y(["notices-pager-num",{active:t===s.value}]),onClick:V=>y(t)},o(t),11,$n))),128)),w.value.last<d.value?(i(),l(x,{key:1},[w.value.last<d.value-1?(i(),l("span",jn,"…")):h("",!0),n("button",{type:"button",class:"notices-pager-num",onClick:e[7]||(e[7]=t=>y(d.value))},o(d.value),1)],64)):h("",!0),n("button",{type:"button",class:"notices-pager-btn",disabled:s.value>=d.value,onClick:e[8]||(e[8]=t=>y(s.value+1))},"পরবর্তী ›",8,An)])):h("",!0)])])],64))}};export{Ln as default};
