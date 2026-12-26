import{q as o,B as c,G as p,U as x,u as n,x as e,L as g,F as s,A as f,y as i,M as b,p as l}from"./index-KCVZzbcW.js";import{_ as u}from"./PageStyle-Bwq0AmbL.js";const m=`/* Holiday list page */\r
.holidays-panel {\r
    background: #fff;\r
    padding: 22px 18px 28px;\r
    margin: 12px 0 28px;\r
    box-shadow: #000 0 0 3px;\r
}\r
\r
.holidays-heading {\r
    margin: 0 0 6px;\r
    padding-bottom: 14px;\r
    text-align: center;\r
    font-size: 28px;\r
    font-weight: 700;\r
    color: #0b3d6e;\r
    font-family: 'Siyam Rupali', Arial, sans-serif;\r
    position: relative;\r
}\r
\r
.holidays-heading::after {\r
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
.holidays-heading::before {\r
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
.holidays-sub {\r
    text-align: center;\r
    color: #5a6775;\r
    font-size: 13px;\r
    line-height: 1.55;\r
    margin: 18px auto 20px;\r
    max-width: 720px;\r
}\r
\r
.holidays-sub span {\r
    color: #0b3d6e;\r
    font-weight: 600;\r
}\r
\r
.holidays-bar {\r
    display: flex;\r
    flex-wrap: wrap;\r
    align-items: center;\r
    gap: 10px;\r
    background: #f4f8fb;\r
    border: 1px solid #d7dee7;\r
    border-radius: 4px;\r
    padding: 12px 14px;\r
    margin-bottom: 16px;\r
}\r
\r
.holidays-bar label {\r
    margin: 0;\r
    font-weight: 700;\r
    color: #0b3d6e;\r
    font-size: 13px;\r
}\r
\r
.holidays-bar select {\r
    min-width: 120px;\r
    height: 36px;\r
    padding: 0 10px;\r
    border: 1px solid #c5d0dc;\r
    border-radius: 4px;\r
    background: #fff;\r
    font-size: 14px;\r
}\r
\r
.holidays-chip {\r
    margin-left: auto;\r
    background: #0b3d6e;\r
    color: #fff;\r
    font-weight: 700;\r
    font-size: 13px;\r
    padding: 6px 12px;\r
    border-radius: 999px;\r
}\r
\r
.holidays-table-wrap {\r
    overflow-x: auto;\r
    border: 1px solid #d7dee7;\r
    border-radius: 4px;\r
}\r
\r
.holidays-table {\r
    width: 100%;\r
    border-collapse: collapse;\r
    font-size: 14px;\r
    margin: 0;\r
    background: #fff;\r
}\r
\r
.holidays-table th,\r
.holidays-table td {\r
    border: 1px solid #d7dee7;\r
    padding: 11px 12px;\r
    vertical-align: middle;\r
}\r
\r
.holidays-table thead th {\r
    background: #0b3d6e;\r
    color: #fff;\r
    font-weight: 700;\r
    text-align: center;\r
    white-space: nowrap;\r
}\r
\r
.holidays-table tbody tr:nth-child(even) td {\r
    background: #f8fafc;\r
}\r
\r
.holidays-table tbody tr:hover td {\r
    background: #eef5fb;\r
}\r
\r
.holidays-table .col-sl {\r
    width: 70px;\r
    text-align: center;\r
    font-weight: 600;\r
    color: #0b3d6e;\r
}\r
\r
.holidays-table .col-title {\r
    text-align: left;\r
}\r
\r
.holidays-name {\r
    font-weight: 700;\r
    color: #243447;\r
}\r
\r
.holidays-table .col-date {\r
    text-align: left;\r
    color: #445;\r
    font-size: 13px;\r
}\r
\r
.holidays-from,\r
.holidays-to {\r
    display: inline-block;\r
}\r
\r
.holidays-table .col-date .fa {\r
    margin: 0 8px;\r
    color: #f15a22;\r
    font-size: 12px;\r
}\r
\r
.holidays-table .col-days {\r
    width: 110px;\r
    text-align: center;\r
}\r
\r
.holidays-days {\r
    display: inline-block;\r
    min-width: 36px;\r
    padding: 4px 10px;\r
    border-radius: 999px;\r
    background: #e8eef5;\r
    color: #0b3d6e;\r
    font-weight: 700;\r
}\r
\r
.holidays-empty {\r
    text-align: center;\r
    color: #6b7785;\r
    padding: 32px 12px !important;\r
    font-style: italic;\r
}\r
\r
.holidays-table tfoot td {\r
    background: #0b3d6e;\r
    color: #fff;\r
    font-weight: 700;\r
}\r
\r
.holidays-total-label {\r
    text-align: right;\r
    padding-right: 18px !important;\r
}\r
\r
.holidays-total-value {\r
    text-align: center;\r
    font-size: 15px;\r
    color: #ffd7c2 !important;\r
}\r
\r
@media (max-width: 575px) {\r
    .holidays-heading {\r
        font-size: 22px;\r
    }\r
\r
    .holidays-chip {\r
        margin-left: 0;\r
        width: 100%;\r
        text-align: center;\r
    }\r
\r
    .holidays-table .col-date .fa {\r
        display: block;\r
        margin: 6px 0;\r
        text-align: center;\r
    }\r
}\r
`,w={class:"content container"},k={class:"holidays-panel"},_={class:"holidays-heading"},v={class:"holidays-bar"},z=["value"],S=["value"],N={class:"holidays-chip"},A={class:"holidays-table-wrap"},B={class:"holidays-table"},V={class:"col-sl"},C={class:"col-title"},F={class:"holidays-name"},H={class:"col-date"},L={class:"holidays-from"},X={class:"holidays-to"},q={class:"col-days"},D={class:"holidays-days"},E={key:0},G={key:0},M={class:"holidays-total-value"},U={__name:"Holidays",props:{title:String,year:Number,years:Array,rows:Array,total:String},setup(a){const y=d=>b.get("/vacation",{year:d},{preserveScroll:!0,preserveState:!0});return(d,r)=>(l(),o(s,null,[c(p(x),{title:a.title},null,8,["title"]),c(u,{css:p(m)},null,8,["css"]),n("div",w,[n("div",k,[n("h1",_,e(a.title||"ছুটির তালিকা"),1),r[6]||(r[6]=n("p",{class:"holidays-sub"},[g("সরকারি/বেসরকারি মাধ্যমিক ও নিম্নমাধ্যমিক বিদ্যালয়সমূহের অনুমোদিত ছুটির তালিকা "),n("span",null,"(শুক্রবার ব্যতীত দিন সংখ্যা)")],-1)),n("div",v,[r[1]||(r[1]=n("label",{for:"holiday_year"},"বছর",-1)),n("select",{id:"holiday_year",value:a.year,onChange:r[0]||(r[0]=t=>y(t.target.value))},[(l(!0),o(s,null,f(a.years,t=>(l(),o("option",{key:t,value:t},e(t),9,S))),128))],40,z),n("span",N,e(a.year)+" সাল",1)]),n("div",A,[n("table",B,[r[5]||(r[5]=n("thead",null,[n("tr",null,[n("th",{class:"col-sl"},"ক্রমিক"),n("th",null,"পর্বের নাম"),n("th",null,"তারিখ ও বার"),n("th",{class:"col-days"},"দিন সংখ্যা")])],-1)),n("tbody",null,[(l(!0),o(s,null,f(a.rows,(t,h)=>(l(),o("tr",{key:h},[n("td",V,e(h+1),1),n("td",C,[n("span",F,e(t.title),1)]),n("td",H,[n("span",L,e(t.from),1),t.to?(l(),o(s,{key:0},[r[2]||(r[2]=n("i",{class:"fa fa-arrow-right","aria-hidden":"true"},null,-1)),n("span",X,e(t.to),1)],64)):i("",!0)]),n("td",q,[n("span",D,e(t.days),1)])]))),128)),a.rows.length?i("",!0):(l(),o("tr",E,[...r[3]||(r[3]=[n("td",{colspan:"4",class:"holidays-empty"},"এই বছরের কোনো ছুটি এখনো যোগ করা হয়নি।",-1)])]))]),a.rows.length?(l(),o("tfoot",G,[n("tr",null,[r[4]||(r[4]=n("td",{colspan:"3",class:"holidays-total-label"},"মোট ছুটির দিন (শুক্রবার বাদে)",-1)),n("td",M,e(a.total)+" দিন",1)])])):i("",!0)])])])])],64))}};export{U as default};
