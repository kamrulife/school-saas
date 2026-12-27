import{q as l,B as r,G as d,U as c,u as t,x as i,F as m,A as u,C as _,P as h,y as g,p as n}from"./index-Cka0nndY.js";import{_ as p}from"./PageStyle-PiwfL11v.js";import{_ as f}from"./site-D0PYIsyC.js";const x=`/* From the original design: important-links/index.html */
.imp_logo img {\r\r
    max-height: 65px;\r\r
    max-width: 120px;\r\r
    margin-right: 8px;\r\r
    margin-bottom: 5px;\r\r
}
`,b={class:"container student_listing"},y={class:"heading-titl head"},k={class:"panel panel-default"},v={class:"panel-body"},B={class:"table table-bordered"},N={class:"imp_logo"},V=["src","alt"],L={__name:"Links",props:{title:String,links:Array},setup(a){return(C,s)=>(n(),l(m,null,[r(d(c),{title:a.title},null,8,["title"]),r(p,{css:d(x)},null,8,["css"]),t("div",b,[t("h2",y,i(a.title||"সকল গুরুত্বপূর্ণ লিঙ্ক"),1),t("div",k,[s[1]||(s[1]=t("div",{class:"panel-heading"},"লিংক সমূহ",-1)),t("div",v,[t("table",B,[s[0]||(s[0]=t("thead",null,[t("tr",null,[t("th",null,"ক্রমিক"),t("th",null,"নাম"),t("th",null,"বর্ণনা")])],-1)),t("tbody",null,[(n(!0),l(m,null,u(a.links,(e,o)=>(n(),l("tr",{key:o},[t("td",null,i(o+1),1),t("td",null,[r(f,{href:e.url,blank:""},{default:_(()=>[h(i(e.title),1)]),_:2},1032,["href"])]),t("td",N,[e.image?(n(),l("img",{key:0,src:e.image,alt:e.title},null,8,V)):g("",!0)])]))),128))])])])])])],64))}};export{L as default};
