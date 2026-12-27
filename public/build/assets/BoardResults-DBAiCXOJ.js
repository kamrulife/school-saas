import{q as n,B as b,G as p,U as x,u as r,x as e,F as s,A as d,c as h,p as t,z as g}from"./index-Cka0nndY.js";import{_ as m}from"./PageStyle-PiwfL11v.js";const y=`.br-panel {\r
    background: #fff;\r
    padding: 18px 14px 24px;\r
    margin: 10px 0 24px;\r
    box-shadow: #000 0 0 3px;\r
}\r
\r
.br-heading {\r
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
.br-heading::after {\r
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
.br-heading::before {\r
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
.br-sub {\r
    text-align: center;\r
    color: #6b7785;\r
    font-size: 14px;\r
    margin: 18px 0 20px;\r
}\r
\r
.br-group {\r
    margin-bottom: 22px;\r
}\r
\r
.br-group:last-child {\r
    margin-bottom: 0;\r
}\r
\r
.br-group-title {\r
    margin: 0 0 10px;\r
    padding: 10px 14px;\r
    background: #0b3d6e;\r
    color: #fff;\r
    font-size: 16px;\r
    font-weight: 700;\r
    font-family: 'Siyam Rupali', Arial, sans-serif;\r
    border-radius: 4px 4px 0 0;\r
}\r
\r
.br-table-wrap {\r
    overflow-x: auto;\r
    border: 1px solid #cfcfcf;\r
    border-top: none;\r
}\r
\r
.br-table {\r
    width: 100%;\r
    border-collapse: collapse;\r
    background: #fff;\r
    font-size: 14px;\r
    margin: 0;\r
}\r
\r
.br-table th,\r
.br-table td {\r
    border: 1px solid #cfcfcf;\r
    padding: 8px 10px;\r
    text-align: center;\r
    vertical-align: middle;\r
    height: 46px;\r
    line-height: 1.35;\r
}\r
\r
.br-table thead th {\r
    background: #eef5fb;\r
    color: #0b3d6e;\r
    font-weight: 700;\r
    white-space: nowrap;\r
}\r
\r
.br-table tbody td {\r
    color: #222;\r
}\r
\r
.br-table tbody tr:nth-child(even) td {\r
    background: #f9fbfd;\r
}\r
\r
.br-year {\r
    font-weight: 700;\r
    color: #0b3d6e;\r
}\r
\r
.br-percent {\r
    display: inline-block;\r
    min-width: 52px;\r
    padding: 3px 8px;\r
    border-radius: 3px;\r
    background: #e8f7ee;\r
    color: #1a7a3c;\r
    font-weight: 700;\r
}\r
\r
.br-empty {\r
    text-align: center;\r
    color: #666;\r
    background: #f8fafc;\r
    border: 1px dashed #c5d0dc;\r
    padding: 28px 12px;\r
}\r
\r
@media (max-width: 575px) {\r
    .br-heading {\r
        font-size: 22px;\r
    }\r
\r
    .br-table {\r
        font-size: 12px;\r
    }\r
\r
    .br-table th,\r
    .br-table td {\r
        padding: 6px;\r
        height: 40px;\r
    }\r
}\r
`,_={class:"content container"},k={class:"br-panel"},w={class:"br-heading"},z={class:"br-group-title"},v={class:"br-table-wrap"},A={class:"br-table"},B={class:"br-year"},R={class:"br-percent"},S={key:1,class:"br-empty"},V={__name:"BoardResults",props:{title:String,boardResults:Array},setup(a){const c=h(()=>g().props.web.settings.web_label_result_suffix||"ফলাফল");return(F,l)=>(t(),n(s,null,[b(p(x),{title:a.title},null,8,["title"]),b(m,{css:p(y)},null,8,["css"]),r("div",_,[r("div",k,[r("h1",w,e(a.title||"পাবলিক পরীক্ষার ফলাফল"),1),l[1]||(l[1]=r("p",{class:"br-sub"},"বোর্ড ও পাবলিক পরীক্ষার সারাংশ ফলাফল",-1)),a.boardResults.length?(t(!0),n(s,{key:0},d(a.boardResults,i=>(t(),n("section",{key:i.exam,class:"br-group"},[r("h2",z,e(i.exam)+" "+e(c.value),1),r("div",v,[r("table",A,[l[0]||(l[0]=r("thead",null,[r("tr",null,[r("th",null,"সাল"),r("th",null,"মোট পরীক্ষার্থী"),r("th",null,"মোট পাশ"),r("th",null,"A+"),r("th",null,"A"),r("th",null,"A-"),r("th",null,"B"),r("th",null,"C"),r("th",null,"D"),r("th",null,"F"),r("th",null,"শতকরা")])],-1)),r("tbody",null,[(t(!0),n(s,null,d(i.rows,o=>(t(),n("tr",{key:o.year},[r("td",B,e(o.year),1),(t(!0),n(s,null,d(o.cells,(f,u)=>(t(),n("td",{key:u},e(f),1))),128)),r("td",null,[r("span",R,e(o.percent),1)])]))),128))])])])]))),128)):(t(),n("p",S,"এখনো কোনো পাবলিক ফলাফল যোগ করা হয়নি।"))])])],64))}};export{V as default};
