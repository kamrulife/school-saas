import{q as e,B as a,G as f,U as m,u as r,x as c,F as u,A as h,C as d,P as x,p as s}from"./index-Cka0nndY.js";import{_ as b}from"./PageStyle-PiwfL11v.js";import{_ as l}from"./site-D0PYIsyC.js";const _=`.courses-panel {\r
    background: #fff;\r
    padding: 22px 18px 28px;\r
    margin: 12px 0 28px;\r
    box-shadow: #000 0 0 3px;\r
}\r
\r
.courses-heading {\r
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
.courses-heading::after {\r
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
.courses-heading::before {\r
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
.courses-sub {\r
    text-align: center;\r
    color: #6b7785;\r
    font-size: 14px;\r
    margin: 18px 0 22px;\r
}\r
\r
.courses-grid {\r
    display: grid;\r
    grid-template-columns: repeat(3, minmax(0, 1fr));\r
    gap: 18px;\r
}\r
\r
.course-card {\r
    border: 1px solid #e2e8f0;\r
    border-radius: 8px;\r
    overflow: hidden;\r
    background: #fff;\r
    box-shadow: 0 2px 10px rgba(11, 61, 110, 0.06);\r
    display: flex;\r
    flex-direction: column;\r
    transition: transform .2s, box-shadow .2s;\r
}\r
\r
.course-card:hover {\r
    transform: translateY(-3px);\r
    box-shadow: 0 8px 22px rgba(11, 61, 110, 0.12);\r
}\r
\r
.course-card-media {\r
    display: block;\r
    aspect-ratio: 16 / 10;\r
    overflow: hidden;\r
    background: #e8eef5;\r
}\r
\r
.course-card-media img {\r
    width: 100%;\r
    height: 100%;\r
    object-fit: cover;\r
    display: block;\r
    transition: transform .35s;\r
}\r
\r
.course-card:hover .course-card-media img {\r
    transform: scale(1.04);\r
}\r
\r
.course-card-body {\r
    padding: 14px 14px 16px;\r
    display: flex;\r
    flex-direction: column;\r
    flex: 1;\r
}\r
\r
.course-card-title {\r
    margin: 0 0 14px;\r
    font-size: 17px;\r
    font-weight: 700;\r
    line-height: 1.4;\r
    font-family: 'Siyam Rupali', Arial, sans-serif;\r
    flex: 1;\r
}\r
\r
.course-card-title a {\r
    color: #0b3d6e;\r
    text-decoration: none;\r
}\r
\r
.course-card-title a:hover {\r
    color: #f15a22;\r
}\r
\r
.course-card-footer {\r
    display: flex;\r
    align-items: center;\r
    justify-content: space-between;\r
    gap: 10px;\r
}\r
\r
.course-card-price {\r
    color: #f15a22;\r
    font-weight: 800;\r
    font-size: 16px;\r
}\r
\r
.course-card-price--free {\r
    color: #0b3d6e;\r
    font-size: 13px;\r
    font-weight: 600;\r
}\r
\r
.course-card-btn {\r
    display: inline-flex;\r
    align-items: center;\r
    gap: 5px;\r
    padding: 7px 12px;\r
    background: #0b3d6e;\r
    color: #fff !important;\r
    border-radius: 4px;\r
    font-size: 13px;\r
    font-weight: 600;\r
    text-decoration: none;\r
}\r
\r
.course-card-btn:hover {\r
    background: #f15a22;\r
}\r
\r
.courses-empty {\r
    text-align: center;\r
    color: #6b7785;\r
    padding: 40px 12px;\r
}\r
\r
@media (max-width: 991px) {\r
    .courses-grid {\r
        grid-template-columns: repeat(2, minmax(0, 1fr));\r
    }\r
}\r
\r
@media (max-width: 575px) {\r
    .courses-heading {\r
        font-size: 22px;\r
    }\r
\r
    .courses-grid {\r
        grid-template-columns: 1fr;\r
    }\r
}\r
`,y={class:"content container"},w={class:"courses-panel"},k={class:"courses-heading"},v={key:0,class:"courses-grid"},z=["src","alt"],A={class:"course-card-body"},S={class:"course-card-title"},B={class:"course-card-footer"},C={key:0,class:"course-card-price"},j={key:1,class:"course-card-price course-card-price--free"},E={key:1,class:"courses-empty"},L="/site/images/uploads/2025/06/2.jpg",$={__name:"Courses",props:{title:String,courses:Array},setup(o){const p=t=>t?String(t).includes("৳")?t:`৳ ${t}`:null;return(t,i)=>(s(),e(u,null,[a(f(m),{title:o.title},null,8,["title"]),a(b,{css:f(_)},null,8,["css"]),r("div",y,[r("div",w,[r("h1",k,c(o.title||"আমাদের কোর্স"),1),i[1]||(i[1]=r("p",{class:"courses-sub"},"দক্ষতা উন্নয়নের জন্য আমাদের স্বল্পমেয়াদী কোর্সসমূহ",-1)),o.courses.length?(s(),e("div",v,[(s(!0),e(u,null,h(o.courses,(n,g)=>(s(),e("article",{key:g,class:"course-card"},[a(l,{href:n.url,class:"course-card-media"},{default:d(()=>[r("img",{src:n.image||L,alt:n.title,loading:"lazy"},null,8,z)]),_:2},1032,["href"]),r("div",A,[r("h2",S,[a(l,{href:n.url},{default:d(()=>[x(c(n.title),1)]),_:2},1032,["href"])]),r("div",B,[p(n.price)?(s(),e("span",C,c(p(n.price)),1)):(s(),e("span",j,"বিনামূল্যে জানুন")),a(l,{href:n.url,class:"course-card-btn"},{default:d(()=>[...i[0]||(i[0]=[x("বিস্তারিত ",-1),r("i",{class:"fa fa-angle-right","aria-hidden":"true"},null,-1)])]),_:1},8,["href"])])])]))),128))])):(s(),e("p",E,"এখনো কোনো কোর্স যোগ করা হয়নি।"))])])],64))}};export{$ as default};
