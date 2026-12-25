import{q as s,B as r,G as d,U as h,u as t,x as l,F as c,A as u,L as _,p as a}from"./index-BFn0Aatl.js";import{_ as g}from"./PageStyle-D0xuZYec.js";const p=`/* From the original design: downloads-post/index.html */
header.page-heading { padding: 22px 0 0; }\r
h1.heading-title { margin: 0; font-size: 22px; }\r
.icn i {\r
    font-size: 18px;\r
    margin-right: 6px;\r
    color: #0073aa;\r
}\r
.icn:hover i {\r
    color: #d54e21;\r
}
`,m={class:"content container listing_page"},f={class:"page-wrapper"},x={class:"page-heading clearfix"},v={class:"heading-title"},w={class:"row events student_listing"},y={class:"col-md-12"},b={class:"table-responsive"},B={class:"table table-striped"},k=["href"],z={__name:"Downloads",props:{title:String,files:Array},setup(n){return(F,e)=>(a(),s(c,null,[r(d(h),{title:n.title},null,8,["title"]),r(g,{css:d(p)},null,8,["css"]),t("div",m,[t("div",f,[t("header",x,[t("h1",v,l(n.title||"ডাউনলোড"),1)]),t("div",w,[t("div",y,[t("div",b,[t("table",B,[e[1]||(e[1]=t("thead",null,[t("tr",null,[t("th",null,"#"),t("th",null,"শিরোনাম"),t("th",null,"ফাইল")])],-1)),t("tbody",null,[(a(!0),s(c,null,u(n.files,(i,o)=>(a(),s("tr",{key:o},[t("td",null,l(o+1),1),t("td",null,l(i.title),1),t("td",null,[t("a",{href:i.url,class:"icn",download:""},[...e[0]||(e[0]=[t("i",{class:"glyphicon glyphicon-download-alt"},null,-1),_(" ডাউনলোড",-1)])],8,k)])]))),128))])])])])])])])],64))}};export{z as default};
