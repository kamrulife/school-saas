import{w as A,q as e,B as _,G as w,U as C,u as n,x as r,F as u,A as x,y as g,v as j,c as p,r as B,p as a,z as P}from"./index-Cka0nndY.js";import{_ as S}from"./PageStyle-PiwfL11v.js";const T=`.cabinet-panel {\r
    background: #fff;\r
    padding: 18px 14px 24px;\r
    margin: 10px 0 24px;\r
    box-shadow: #000 0 0 3px;\r
}\r
\r
.cabinet-heading {\r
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
.cabinet-heading::after {\r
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
.cabinet-heading::before {\r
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
.cabinet-meta {\r
    text-align: center;\r
    color: #666;\r
    font-size: 13px;\r
    margin: 16px 0 12px;\r
}\r
\r
.cabinet-table-wrap {\r
    overflow-x: auto;\r
}\r
\r
.cabinet-table {\r
    width: 100%;\r
    border-collapse: collapse;\r
    background: #fff;\r
    font-size: 14px;\r
    margin: 0;\r
}\r
\r
.cabinet-table th,\r
.cabinet-table td {\r
    border: 1px solid #cfcfcf;\r
    padding: 8px 10px;\r
    text-align: center;\r
    vertical-align: middle;\r
    height: 56px;\r
    line-height: 1.35;\r
}\r
\r
.cabinet-table thead th {\r
    background: #0b3d6e;\r
    color: #fff;\r
    font-weight: 700;\r
    white-space: nowrap;\r
    height: 42px;\r
    padding: 10px 8px;\r
}\r
\r
.cabinet-table tbody td {\r
    color: #222;\r
    background: #fff;\r
}\r
\r
.cabinet-name {\r
    text-align: left;\r
    font-weight: 600;\r
    color: #0b3d6e;\r
}\r
\r
.cabinet-photo-cell a {\r
    display: inline-block;\r
}\r
\r
.cabinet-photo-cell img {\r
    width: 40px;\r
    height: 40px;\r
    object-fit: cover;\r
    object-position: top;\r
    display: inline-block;\r
    border: 1px solid #ddd;\r
    background: #f5f5f5;\r
}\r
\r
.cabinet-empty {\r
    color: #666;\r
    height: auto !important;\r
    padding: 20px 12px !important;\r
}\r
\r
.cabinet-pager {\r
    display: flex;\r
    flex-wrap: wrap;\r
    justify-content: center;\r
    align-items: center;\r
    gap: 6px;\r
    margin-top: 16px;\r
}\r
\r
.cabinet-pager-btn,\r
.cabinet-pager-num {\r
    min-width: 34px;\r
    height: 34px;\r
    padding: 0 10px;\r
    border: 1px solid #c5d0dc;\r
    border-radius: 3px;\r
    background: #fff;\r
    color: #0b3d6e;\r
    font-size: 13px;\r
    font-weight: 600;\r
    cursor: pointer;\r
}\r
\r
.cabinet-pager-btn:hover:not(:disabled),\r
.cabinet-pager-num:hover {\r
    background: #eef5fb;\r
    border-color: #0b3d6e;\r
}\r
\r
.cabinet-pager-num.active {\r
    background: #0b3d6e;\r
    border-color: #0b3d6e;\r
    color: #fff;\r
}\r
\r
.cabinet-pager-btn:disabled {\r
    opacity: 0.45;\r
    cursor: not-allowed;\r
}\r
\r
@media (max-width: 575px) {\r
    .cabinet-heading {\r
        font-size: 22px;\r
    }\r
\r
    .cabinet-table {\r
        font-size: 12px;\r
    }\r
\r
    .cabinet-table th,\r
    .cabinet-table td {\r
        padding: 6px;\r
        height: 48px;\r
    }\r
\r
    .cabinet-photo-cell img {\r
        width: 34px;\r
        height: 34px;\r
    }\r
}\r
`,V={class:"content container"},$={class:"cabinet-panel"},E={class:"cabinet-heading"},M={class:"cabinet-meta"},N={key:0,class:"t3-people-grid"},R={class:"t3-person-photo"},F=["href","title"],G=["src","alt"],X={key:0},q={key:0,class:"t3-empty"},D={key:1,class:"cabinet-table-wrap"},L={class:"cabinet-table"},U={class:"cabinet-name"},H={class:"cabinet-photo-cell"},I=["href","title"],J=["src","alt"],K={key:0},O={key:2,class:"cabinet-pager","aria-label":"পেজিনেশন"},Q=["disabled"],W=["onClick"],Y=["disabled"],f="/uploads/students/stu-b1.jpg",s=20,tn={__name:"Cabinet",props:{title:String,heading:String,people:Array},setup(l){const c=l,y=p(()=>P().props.web?.design==="3"),o=B(1),b=p(()=>Math.max(1,Math.ceil(c.people.length/s))),v=p(()=>c.people.slice((o.value-1)*s,o.value*s)),k=p(()=>c.people.length?(o.value-1)*s+1:0),z=p(()=>Math.min(o.value*s,c.people.length));A(()=>c.people,()=>{o.value=1});function m(h){h<1||h>b.value||(o.value=h,window.scrollTo({top:0,behavior:"smooth"}))}return(h,i)=>(a(),e(u,null,[_(w(C),{title:l.title},null,8,["title"]),_(S,{css:w(T)},null,8,["css"]),n("div",V,[n("div",$,[n("h1",E,r(l.heading),1),n("p",M,"মোট "+r(l.people.length)+" জন · দেখানো হচ্ছে "+r(k.value)+"–"+r(z.value),1),y.value?(a(),e("div",N,[(a(!0),e(u,null,x(v.value,(t,d)=>(a(),e("article",{key:d,class:"t3-person-card"},[n("span",R,[n("a",{href:t.photo||f,"data-fancybox":"cabinet",title:t.name},[n("img",{src:t.photo||f,alt:t.name},null,8,G)],8,F)]),n("strong",null,r(t.name),1),n("em",null,r(t.designation||""),1),t.class_name||t.roll?(a(),e("small",X,r([t.class_name,t.roll].filter(Boolean).join(" · ")),1)):g("",!0)]))),128)),l.people.length?g("",!0):(a(),e("p",q,"এখনো কোনো স্টুডেন্ট কেবিনেট সদস্য যোগ করা হয়নি।"))])):(a(),e("div",D,[n("table",L,[i[3]||(i[3]=n("thead",null,[n("tr",null,[n("th",{width:"8%"},"ক্রমিক"),n("th",{width:"28%"},"নাম"),n("th",{width:"12%"},"রোল"),n("th",{width:"18%"},"শ্রেণী"),n("th",{width:"20%"},"পদবী"),n("th",{width:"14%"},"ছবি")])],-1)),n("tbody",null,[(a(!0),e(u,null,x(v.value,(t,d)=>(a(),e("tr",{key:d},[n("td",null,r((o.value-1)*s+d+1),1),n("td",U,r(t.name),1),n("td",null,r(t.roll||"—"),1),n("td",null,r(t.class_name||"—"),1),n("td",null,r(t.designation||"—"),1),n("td",H,[n("a",{href:t.photo||f,"data-fancybox":"cabinet",title:t.name},[n("img",{src:t.photo||f,alt:t.name},null,8,J)],8,I)])]))),128)),l.people.length?g("",!0):(a(),e("tr",K,[...i[2]||(i[2]=[n("td",{colspan:"6",class:"cabinet-empty"},"এখনো কোনো স্টুডেন্ট কেবিনেট সদস্য যোগ করা হয়নি।",-1)])]))])])])),b.value>1?(a(),e("nav",O,[n("button",{type:"button",class:"cabinet-pager-btn",disabled:o.value<=1,onClick:i[0]||(i[0]=t=>m(o.value-1))},"‹ পূর্ববর্তী",8,Q),(a(!0),e(u,null,x(b.value,t=>(a(),e("button",{key:t,type:"button",class:j(["cabinet-pager-num",{active:t===o.value}]),onClick:d=>m(t)},r(t),11,W))),128)),n("button",{type:"button",class:"cabinet-pager-btn",disabled:o.value>=b.value,onClick:i[1]||(i[1]=t=>m(o.value+1))},"পরবর্তী ›",8,Y)])):g("",!0)])])],64))}};export{tn as default};
