import{q as a,B as s,G as t,U as i,u as n,x as o,y as l,F as d,p as r}from"./index-BFn0Aatl.js";import{_ as m}from"./PageStyle-D0xuZYec.js";const g=`.message-detail {\r
    background: #fff;\r
    padding: 10px;\r
    margin: 10px 0 20px;\r
    box-shadow: #000 0px 0px 3px;\r
}\r
\r
.message-detail #allheadCaption {\r
    margin: 0 0 12px;\r
    line-height: 25.6px;\r
}\r
\r
.message-detail .message-body {\r
    font-size: 13px;\r
    line-height: 21px;\r
    color: #424242;\r
    text-align: justify;\r
    font-family: 'Siyam Rupali', Arial;\r
}\r
\r
.message-detail .message-body::after {\r
    content: "";\r
    display: table;\r
    clear: both;\r
}\r
\r
.message-detail .message-photo {\r
    float: left;\r
    width: 260px;\r
    height: 300px;\r
    object-fit: cover;\r
    object-position: top;\r
    margin: 0 15px 10px 0;\r
}\r
\r
.message-detail .message-body p {\r
    margin: 0 0 8px;\r
}\r
\r
@media (max-width: 575px) {\r
    .message-detail .message-photo {\r
        float: none;\r
        display: block;\r
        width: 100%;\r
        max-width: 260px;\r
        margin: 0 auto 12px;\r
    }\r
}\r
`,c={class:"content container"},h={class:"message-detail"},p={id:"allheadCaption"},x={class:"message-body"},f=["src","alt"],u=["innerHTML"],v={__name:"Message",props:{title:String,message:Object},setup(e){return(b,y)=>(r(),a(d,null,[s(t(i),{title:e.title},null,8,["title"]),s(m,{css:t(g)},null,8,["css"]),n("div",c,[n("div",h,[n("h2",p,o(e.message.heading),1),n("div",x,[e.message.photo?(r(),a("img",{key:0,class:"message-photo",src:e.message.photo,alt:e.message.name||e.message.heading},null,8,f)):l("",!0),n("div",{innerHTML:e.message.body},null,8,u)])])])],64))}};export{v as default};
