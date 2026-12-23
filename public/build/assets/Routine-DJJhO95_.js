import{q as o,I as g,E as h,U as k,u as n,x as i,G as u,F as d,A as c,y as f,M as v,c as m,p as a}from"./index-BOubW6B2.js";import{_}from"./PageStyle-DonRB0oe.js";const z=`/* Class routine page */
.routine-panel {
    background: #fff;
    padding: 22px 18px 28px;
    margin: 12px 0 28px;
    box-shadow: #000 0 0 3px;
}

.routine-heading {
    margin: 0 0 6px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 28px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.routine-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.routine-heading::before {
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

.routine-sub {
    text-align: center;
    color: #6b7785;
    font-size: 14px;
    margin: 18px 0 22px;
}

.routine-section-title {
    margin: 0 0 12px;
    padding: 10px 12px;
    background: #0b3d6e;
    color: #fff;
    font-size: 15px;
    font-weight: 700;
    border-radius: 4px 4px 0 0;
}

.routine-section-title .fa {
    margin-right: 6px;
    color: #ffd7c2;
}

.routine-files,
.routine-class {
    margin-bottom: 24px;
}

.routine-class-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px;
    background: #f4f8fb;
    border: 1px solid #d7dee7;
    border-radius: 4px;
    padding: 12px 14px;
    margin-bottom: 16px;
}

.routine-class-bar label {
    margin: 0;
    font-weight: 700;
    color: #0b3d6e;
    font-size: 13px;
}

.routine-class-bar select {
    min-width: 180px;
    height: 36px;
    padding: 0 10px;
    border: 1px solid #c5d0dc;
    border-radius: 4px;
    background: #fff;
    font-size: 14px;
}

.routine-class-chip {
    margin-left: auto;
    background: #e8eef5;
    color: #0b3d6e;
    font-weight: 700;
    font-size: 13px;
    padding: 6px 12px;
    border-radius: 999px;
}

.routine-table-wrap {
    overflow-x: auto;
    border: 1px solid #d7dee7;
    border-top: none;
}

.routine-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
    margin: 0;
    background: #fff;
}

.routine-table th,
.routine-table td {
    border: 1px solid #d7dee7;
    padding: 9px 10px;
    text-align: center;
    vertical-align: middle;
}

.routine-table thead th {
    background: #124a78;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}

.routine-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}

.routine-table tbody tr:hover td {
    background: #eef5fb;
}

.routine-table .col-title {
    text-align: left;
    font-weight: 600;
    color: #243447;
}

.routine-table .col-sl { width: 56px; }
.routine-table .col-date { width: 110px; }
.routine-table .col-act { width: 110px; }
.routine-table .col-time {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
    font-weight: 600;
    color: #0b3d6e;
}

.routine-subject {
    display: inline-block;
    background: #e8eef5;
    color: #0b3d6e;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
}

.routine-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: 30px;
    padding: 0 10px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    white-space: nowrap;
}

.routine-btn--view {
    background: #0b3d6e;
    color: #fff !important;
}

.routine-btn--view:hover {
    background: #072a4d;
}

.routine-btn--dl {
    background: #fdecea;
    color: #c0392b !important;
}

.routine-btn--dl:hover {
    background: #c0392b;
    color: #fff !important;
}

.routine-days {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.routine-day-title {
    margin: 0;
    padding: 8px 12px;
    background: linear-gradient(90deg, #0b3d6e, #1a6ea0);
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    border-radius: 4px 4px 0 0;
}

.routine-day .routine-table-wrap {
    border-top: 1px solid #d7dee7;
}

.routine-empty {
    text-align: center;
    color: #6b7785;
    background: #f8fafc;
    border: 1px dashed #c5d0dc;
    padding: 28px 12px;
    margin: 0;
}

@media (max-width: 575px) {
    .routine-heading {
        font-size: 22px;
    }

    .routine-class-chip {
        margin-left: 0;
        width: 100%;
        text-align: center;
    }

    .routine-class-bar select {
        width: 100%;
    }
}
`,N={class:"content container"},S={class:"routine-panel"},V={class:"routine-heading"},A={key:0,class:"routine-files"},D={class:"routine-table-wrap"},I={class:"routine-table"},j={class:"col-title"},B=["href"],C=["href"],R={key:1,class:"routine-class"},E={class:"routine-class-bar"},F=["value"],L=["value"],M={key:0,class:"routine-class-chip"},T={key:0,class:"routine-days"},X={class:"routine-day-title"},q={class:"routine-table-wrap"},G={class:"routine-table routine-table--periods"},U={class:"col-time"},$={class:"routine-subject"},H={key:1,class:"routine-empty"},O={__name:"Routine",props:{title:String,files:Array,classes:Array,classId:Number,periods:Array},setup(r){const p=r,w=l=>v.get("/routine",{class:l},{preserveScroll:!0,preserveState:!0}),b=m(()=>p.classes.find(l=>l.id===p.classId)?.name||""),x=m(()=>{const l=[],t=new Map;for(const e of p.periods)t.has(e.day)||(t.set(e.day,[]),l.push(e.day)),t.get(e.day).push(e);return l.map(e=>({day:e,rows:t.get(e)}))});return(l,t)=>(a(),o(d,null,[g(h(k),{title:r.title},null,8,["title"]),g(_,{css:h(z)},null,8,["css"]),n("div",N,[n("div",S,[n("h1",V,i(r.title||"রুটিন"),1),t[8]||(t[8]=n("p",{class:"routine-sub"},"ক্লাস রুটিন ও ডাউনলোডযোগ্য রুটিন ফাইল",-1)),r.files.length?(a(),o("section",A,[t[4]||(t[4]=n("h2",{class:"routine-section-title"},[n("i",{class:"fa fa-download","aria-hidden":"true"}),u(" রুটিন ফাইল")],-1)),n("div",D,[n("table",I,[t[3]||(t[3]=n("thead",null,[n("tr",null,[n("th",{class:"col-sl"},"SL."),n("th",{class:"col-date"},"Date"),n("th",null,"Routine Title"),n("th",{class:"col-act"},"View"),n("th",{class:"col-act"},"Download")])],-1)),n("tbody",null,[(a(!0),o(d,null,c(r.files,(e,s)=>(a(),o("tr",{key:s},[n("td",null,i(s+1),1),n("td",null,i(e.date),1),n("td",j,i(e.title),1),n("td",null,[n("a",{class:"routine-btn routine-btn--view",href:e.url,target:"_blank",rel:"noopener"},[...t[1]||(t[1]=[n("i",{class:"fa fa-eye","aria-hidden":"true"},null,-1),u(" View ",-1)])],8,B)]),n("td",null,[n("a",{class:"routine-btn routine-btn--dl",href:e.url,download:""},[...t[2]||(t[2]=[n("i",{class:"fa fa-download","aria-hidden":"true"},null,-1),u(" Download ",-1)])],8,C)])]))),128))])])])])):f("",!0),r.classes.length?(a(),o("section",R,[t[7]||(t[7]=n("h2",{class:"routine-section-title"},[n("i",{class:"fa fa-calendar","aria-hidden":"true"}),u(" ক্লাস রুটিন")],-1)),n("div",E,[t[5]||(t[5]=n("label",{for:"routine_class"},"শ্রেণী নির্বাচন করুন",-1)),n("select",{id:"routine_class",value:r.classId||"",onChange:t[0]||(t[0]=e=>w(e.target.value))},[(a(!0),o(d,null,c(r.classes,e=>(a(),o("option",{key:e.id,value:e.id},i(e.name),9,L))),128))],40,F),b.value?(a(),o("span",M,i(b.value),1)):f("",!0)]),x.value.length?(a(),o("div",T,[(a(!0),o(d,null,c(x.value,e=>(a(),o("div",{key:e.day,class:"routine-day"},[n("h3",X,i(e.day),1),n("div",q,[n("table",G,[t[6]||(t[6]=n("thead",null,[n("tr",null,[n("th",null,"সময়"),n("th",null,"বিষয়"),n("th",null,"সেকশন"),n("th",null,"শিক্ষক"),n("th",null,"রুম")])],-1)),n("tbody",null,[(a(!0),o(d,null,c(e.rows,(s,y)=>(a(),o("tr",{key:y},[n("td",U,i(s.time),1),n("td",null,[n("span",$,i(s.subject||"—"),1)]),n("td",null,i(s.section||"—"),1),n("td",null,i(s.teacher||"—"),1),n("td",null,i(s.room||"—"),1)]))),128))])])])]))),128))])):(a(),o("p",H,"এই শ্রেণীর রুটিন এখনো দেওয়া হয়নি।"))])):f("",!0)])])],64))}};export{O as default};
