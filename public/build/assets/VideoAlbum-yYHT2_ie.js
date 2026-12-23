import{q as n,I as l,E as s,U as f,u as r,x as o,C as g,G as d,F as c,A as m,y as x,p as e}from"./index-BOubW6B2.js";import{_ as u}from"./PageStyle-DonRB0oe.js";import{_ as h}from"./site-B1Ecj0wH.js";const b=`.gal-panel {\r
    background: #fff;\r
    padding: 18px 14px 24px;\r
    margin: 10px 0 24px;\r
    box-shadow: #000 0 0 3px;\r
}\r
\r
.gal-toolbar {\r
    display: flex;\r
    flex-wrap: wrap;\r
    align-items: flex-start;\r
    justify-content: space-between;\r
    gap: 12px;\r
    margin-bottom: 18px;\r
    padding-bottom: 14px;\r
    border-bottom: 1px solid #e8eef5;\r
}\r
\r
.gal-heading {\r
    margin: 0;\r
    font-size: 26px;\r
    font-weight: 700;\r
    color: #0b3d6e;\r
    font-family: 'Siyam Rupali', Arial, sans-serif;\r
}\r
\r
.gal-heading--left {\r
    text-align: left;\r
}\r
\r
.gal-sub {\r
    color: #6b7785;\r
    font-size: 14px;\r
    margin: 6px 0 0;\r
}\r
\r
.gal-sub--left {\r
    text-align: left;\r
}\r
\r
.gal-back {\r
    display: inline-flex;\r
    align-items: center;\r
    gap: 6px;\r
    height: 36px;\r
    padding: 0 12px;\r
    border: 1px solid #0b3d6e;\r
    border-radius: 4px;\r
    background: #fff;\r
    color: #0b3d6e !important;\r
    font-size: 13px;\r
    font-weight: 700;\r
    text-decoration: none !important;\r
    white-space: nowrap;\r
}\r
\r
.gal-back:hover {\r
    background: #0b3d6e;\r
    color: #fff !important;\r
}\r
\r
.vid-grid {\r
    display: grid;\r
    grid-template-columns: repeat(2, minmax(0, 1fr));\r
    gap: 16px;\r
}\r
\r
.vid-card {\r
    border: 1px solid #d7dee7;\r
    border-radius: 6px;\r
    overflow: hidden;\r
    background: #fff;\r
}\r
\r
.vid-frame {\r
    position: relative;\r
    width: 100%;\r
    padding-top: 56.25%;\r
    background: #0b3d6e;\r
}\r
\r
.vid-frame iframe {\r
    position: absolute;\r
    inset: 0;\r
    width: 100%;\r
    height: 100%;\r
    border: 0;\r
}\r
\r
.vid-link {\r
    display: flex;\r
    align-items: center;\r
    justify-content: center;\r
    gap: 8px;\r
    min-height: 160px;\r
    background: #f4f8fb;\r
    color: #0b3d6e !important;\r
    font-weight: 700;\r
    text-decoration: none !important;\r
}\r
\r
.vid-card h2 {\r
    margin: 0;\r
    padding: 12px 14px;\r
    font-size: 15px;\r
    font-weight: 700;\r
    color: #0b3d6e;\r
    font-family: 'Siyam Rupali', Arial, sans-serif;\r
    line-height: 1.4;\r
    border-top: 1px solid #e8eef5;\r
}\r
\r
.gal-empty {\r
    text-align: center;\r
    color: #666;\r
    background: #f8fafc;\r
    border: 1px dashed #c5d0dc;\r
    padding: 36px 12px;\r
}\r
\r
@media (max-width: 700px) {\r
    .gal-heading {\r
        font-size: 20px;\r
    }\r
\r
    .vid-grid {\r
        grid-template-columns: 1fr;\r
    }\r
}\r
`,y={class:"content container"},_={class:"gal-panel"},k={class:"gal-toolbar"},v={class:"gal-heading gal-heading--left"},w={class:"gal-sub gal-sub--left"},z={key:0,class:"vid-grid"},A={key:0,class:"vid-frame"},V=["src","title"],N=["href"],S={key:2},B={key:1,class:"gal-empty"},R={__name:"VideoAlbum",props:{title:String,videos:Array},setup(a){return(C,i)=>(e(),n(c,null,[l(s(f),{title:a.title},null,8,["title"]),l(u,{css:s(b)},null,8,["css"]),r("div",y,[r("div",_,[r("div",k,[r("div",null,[r("h1",v,o(a.title),1),r("p",w,"মোট "+o(a.videos.length)+" টি ভিডিও",1)]),l(h,{href:"/video-gallery",class:"gal-back"},{default:g(()=>[...i[0]||(i[0]=[r("i",{class:"fa fa-arrow-left","aria-hidden":"true"},null,-1),d(" সব অ্যালবাম",-1)])]),_:1})]),a.videos.length?(e(),n("div",z,[(e(!0),n(c,null,m(a.videos,(t,p)=>(e(),n("article",{key:p,class:"vid-card"},[t.embed?(e(),n("div",A,[r("iframe",{src:t.embed,title:t.title,allowfullscreen:"",loading:"lazy",allow:"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"},null,8,V)])):(e(),n("a",{key:1,class:"vid-link",href:t.url,target:"_blank",rel:"noopener noreferrer"},[...i[1]||(i[1]=[r("i",{class:"fa fa-external-link","aria-hidden":"true"},null,-1),d(" ভিডিও খুলুন ",-1)])],8,N)),t.title?(e(),n("h2",S,o(t.title),1)):x("",!0)]))),128))])):(e(),n("p",B,"এই অ্যালবামে এখনো কোনো ভিডিও নেই।"))])])],64))}};export{R as default};
