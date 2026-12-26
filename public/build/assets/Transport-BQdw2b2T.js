import{q as a,B as l,G as d,U as g,u as r,x as s,F as p,A as m,L as c,y as u,p as e}from"./index-KCVZzbcW.js";import{_ as h}from"./PageStyle-Bwq0AmbL.js";const b=`.transport-panel {\r
    background: #fff;\r
    padding: 22px 18px 28px;\r
    margin: 12px 0 28px;\r
    box-shadow: #000 0 0 3px;\r
}\r
\r
.transport-heading {\r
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
.transport-heading::after {\r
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
.transport-heading::before {\r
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
.transport-sub {\r
    text-align: center;\r
    color: #6b7785;\r
    font-size: 14px;\r
    margin: 18px 0 22px;\r
}\r
\r
.transport-grid {\r
    display: grid;\r
    grid-template-columns: repeat(2, minmax(0, 1fr));\r
    gap: 16px;\r
}\r
\r
.transport-card {\r
    border: 1px solid #d7dee7;\r
    border-radius: 8px;\r
    overflow: hidden;\r
    background: #fff;\r
    box-shadow: 0 2px 10px rgba(11, 61, 110, 0.06);\r
    transition: transform .2s, box-shadow .2s;\r
}\r
\r
.transport-card:hover {\r
    transform: translateY(-2px);\r
    box-shadow: 0 8px 20px rgba(11, 61, 110, 0.12);\r
}\r
\r
.transport-card-top {\r
    display: flex;\r
    gap: 12px;\r
    align-items: center;\r
    padding: 16px;\r
    background: linear-gradient(135deg, #0b3d6e, #1a6ea0);\r
    color: #fff;\r
}\r
\r
.transport-icon {\r
    width: 52px;\r
    height: 52px;\r
    border-radius: 50%;\r
    background: rgba(255, 255, 255, 0.15);\r
    display: flex;\r
    align-items: center;\r
    justify-content: center;\r
    font-size: 22px;\r
    flex: 0 0 52px;\r
}\r
\r
.transport-card-top h2 {\r
    margin: 0 0 4px;\r
    font-size: 18px;\r
    font-weight: 700;\r
}\r
\r
.transport-card-top p {\r
    margin: 0;\r
    font-size: 13px;\r
    opacity: 0.92;\r
}\r
\r
.transport-card-top p .fa {\r
    margin-right: 5px;\r
}\r
\r
.transport-meta {\r
    list-style: none;\r
    margin: 0;\r
    padding: 0;\r
}\r
\r
.transport-meta li {\r
    display: flex;\r
    justify-content: space-between;\r
    gap: 12px;\r
    padding: 12px 16px;\r
    border-top: 1px solid #e8eef5;\r
    font-size: 14px;\r
}\r
\r
.transport-meta li span {\r
    color: #6b7785;\r
}\r
\r
.transport-meta li strong {\r
    color: #243447;\r
    text-align: right;\r
}\r
\r
.transport-meta a {\r
    color: #0b3d6e;\r
    text-decoration: none;\r
    font-weight: 700;\r
}\r
\r
.transport-fare strong {\r
    color: #f15a22 !important;\r
    font-size: 16px;\r
}\r
\r
.transport-empty {\r
    text-align: center;\r
    color: #6b7785;\r
    background: #f8fafc;\r
    border: 1px dashed #c5d0dc;\r
    padding: 36px 12px;\r
}\r
\r
@media (max-width: 700px) {\r
    .transport-heading {\r
        font-size: 22px;\r
    }\r
\r
    .transport-grid {\r
        grid-template-columns: 1fr;\r
    }\r
}\r
`,y={class:"content container"},_={class:"transport-panel"},k={class:"transport-heading"},v={key:0,class:"transport-grid"},w={class:"transport-card-top"},z={key:0},N={class:"transport-meta"},B=["href"],S={class:"transport-fare"},V={key:1,class:"transport-empty"},j={__name:"Transport",props:{title:String,routes:Array},setup(i){const f=o=>{if(o==null||o==="")return"—";const n=Number(o);return Number.isNaN(n)?String(o):"৳ "+n.toLocaleString("en-BD")};return(o,n)=>(e(),a(p,null,[l(d(g),{title:i.title},null,8,["title"]),l(h,{css:d(b)},null,8,["css"]),r("div",y,[r("div",_,[r("h1",k,s(i.title||"পরিবহন"),1),n[5]||(n[5]=r("p",{class:"transport-sub"},"স্কুল বাসের রুট, যানবাহন ও ভাড়ার তথ্য",-1)),i.routes.length?(e(),a("div",v,[(e(!0),a(p,null,m(i.routes,(t,x)=>(e(),a("article",{key:x,class:"transport-card"},[r("div",w,[n[1]||(n[1]=r("span",{class:"transport-icon"},[r("i",{class:"fa fa-bus","aria-hidden":"true"})],-1)),r("div",null,[r("h2",null,s(t.name),1),t.vehicle_no?(e(),a("p",z,[n[0]||(n[0]=r("i",{class:"fa fa-id-card-o","aria-hidden":"true"},null,-1)),c(" "+s(t.vehicle_no),1)])):u("",!0)])]),r("ul",N,[r("li",null,[n[2]||(n[2]=r("span",null,"ড্রাইভার",-1)),r("strong",null,s(t.driver_name||"—"),1)]),r("li",null,[n[3]||(n[3]=r("span",null,"মোবাইল",-1)),r("strong",null,[t.driver_phone?(e(),a("a",{key:0,href:`tel:${t.driver_phone}`},s(t.driver_phone),9,B)):(e(),a(p,{key:1},[c("—")],64))])]),r("li",S,[n[4]||(n[4]=r("span",null,"রুট ভাড়া",-1)),r("strong",null,s(f(t.fare)),1)])])]))),128))])):(e(),a("p",V,"এখনো কোনো পরিবহন রুট যোগ করা হয়নি।"))])])],64))}};export{j as default};
