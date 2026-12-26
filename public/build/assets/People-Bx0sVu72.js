import{w as T,D as $,q as o,B as _,G as y,U as B,u as n,x as p,F as g,A as m,y as b,v as N,c as r,r as j,p as t,z as M}from"./index-KCVZzbcW.js";import{_ as S}from"./PageStyle-Bwq0AmbL.js";import V from"./Theme4Teachers-2rWq94F5.js";import"./site-BYSaoAAF.js";const D=`/* People directories — same table style as teachers (20 per page) */
.people-panel {
    background: #fff;
    padding: 18px 14px 24px;
    margin: 10px 0 24px;
    box-shadow: #000 0 0 3px;
}

.people-heading {
    margin: 0 0 6px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 26px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.people-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.people-heading::before {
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

.people-meta {
    text-align: center;
    color: #666;
    font-size: 13px;
    margin: 16px 0 12px;
}

.people-table-wrap {
    overflow-x: auto;
}

.people-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    font-size: 14px;
    margin: 0;
}

.people-table th,
.people-table td {
    border: 1px solid #cfcfcf;
    padding: 8px 10px;
    text-align: center;
    vertical-align: middle;
    height: 56px;
    line-height: 1.35;
}

.people-table thead th {
    background: #0b3d6e;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
    height: 42px;
    padding: 10px 8px;
}

.people-table tbody td {
    color: #222;
    background: #fff;
}

.people-phone a {
    color: #222;
    text-decoration: none;
}

.people-phone a:hover {
    color: #0b3d6e;
    text-decoration: underline;
}

.people-photo-cell img {
    width: 40px;
    height: 40px;
    object-fit: cover;
    object-position: top;
    display: inline-block;
    border: 1px solid #ddd;
    background: #f5f5f5;
}

.people-empty {
    color: #666;
    height: auto !important;
    padding: 20px 12px !important;
}

.people-pager {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 6px;
    margin-top: 16px;
}

.people-pager-btn,
.people-pager-num {
    min-width: 34px;
    height: 34px;
    padding: 0 10px;
    border: 1px solid #c5d0dc;
    border-radius: 3px;
    background: #fff;
    color: #0b3d6e;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.people-pager-btn:hover:not(:disabled),
.people-pager-num:hover {
    background: #eef5fb;
    border-color: #0b3d6e;
}

.people-pager-num.active {
    background: #0b3d6e;
    border-color: #0b3d6e;
    color: #fff;
}

.people-pager-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

@media (max-width: 575px) {
    .people-heading {
        font-size: 22px;
    }

    .people-table {
        font-size: 12px;
    }

    .people-table th,
    .people-table td {
        padding: 6px;
        height: 48px;
    }

    .people-photo-cell img {
        width: 34px;
        height: 34px;
    }
}
`,E={class:"content container"},R={class:"people-panel"},F={class:"people-heading"},G={class:"people-meta"},X={key:0,class:"t3-people-grid"},q={class:"t3-person-photo"},I=["src","alt"],L={key:0},U={key:0,class:"t3-empty"},H={key:1,class:"people-table-wrap"},J={class:"people-table"},K={class:"people-name"},O={class:"people-phone"},Q=["href"],W={key:1},Y={class:"people-photo-cell"},Z=["src","alt"],ee={key:0},ne={key:2,class:"people-pager","aria-label":"পেজিনেশন"},te=["disabled"],oe=["onClick"],le=["disabled"],k="/site/images/uploads/2025/10/people/person-m1.jpg",c=20,re={__name:"People",props:{title:String,heading:String,people:Array},setup(s){const d=s,x=r(()=>M().props.web?.design),w=r(()=>x.value==="3"),z=r(()=>x.value==="4"),A=r(()=>(d.people||[]).map(l=>({name:l.name,phone:l.phone||"",designation:l.designation||l.category||l.period||"",photo:l.photo,url:l.url||"#"}))),a=j(1),h=r(()=>Math.max(1,Math.ceil(d.people.length/c))),v=r(()=>d.people.slice((a.value-1)*c,a.value*c)),C=r(()=>d.people.length?(a.value-1)*c+1:0),P=r(()=>Math.min(a.value*c,d.people.length));T(()=>d.people,()=>{a.value=1});function f(l){l<1||l>h.value||(a.value=l,window.scrollTo({top:0,behavior:"smooth"}))}return(l,i)=>z.value?(t(),$(V,{key:0,title:s.heading||s.title,teachers:A.value},null,8,["title","teachers"])):(t(),o(g,{key:1},[_(y(B),{title:s.title},null,8,["title"]),_(S,{css:y(D)},null,8,["css"]),n("div",E,[n("div",R,[n("h2",F,p(s.heading),1),n("p",G,"মোট "+p(s.people.length)+" জন · দেখানো হচ্ছে "+p(C.value)+"–"+p(P.value),1),w.value?(t(),o("div",X,[(t(!0),o(g,null,m(v.value,(e,u)=>(t(),o("article",{key:u,class:"t3-person-card"},[n("span",q,[n("img",{src:e.photo||k,alt:e.name},null,8,I)]),n("strong",null,p(e.name),1),n("em",null,p(e.designation||e.category||e.period||""),1),e.phone?(t(),o("small",L,p(e.phone),1)):b("",!0)]))),128)),s.people.length?b("",!0):(t(),o("p",U,"কোনো তথ্য পাওয়া যায়নি।"))])):(t(),o("div",H,[n("table",J,[i[3]||(i[3]=n("thead",null,[n("tr",null,[n("th",null,"Name"),n("th",null,"Mobile Number"),n("th",null,"Designation"),n("th",null,"Image")])],-1)),n("tbody",null,[(t(!0),o(g,null,m(v.value,(e,u)=>(t(),o("tr",{key:u},[n("td",K,p(e.name),1),n("td",O,[e.phone?(t(),o("a",{key:0,href:`tel:${e.phone}`},p(e.phone),9,Q)):(t(),o("span",W,"—"))]),n("td",null,p(e.designation||e.category||e.period||"—"),1),n("td",Y,[n("img",{src:e.photo||k,alt:e.name},null,8,Z)])]))),128)),s.people.length?b("",!0):(t(),o("tr",ee,[...i[2]||(i[2]=[n("td",{colspan:"4",class:"people-empty"},"কোনো তথ্য পাওয়া যায়নি।",-1)])]))])])])),h.value>1?(t(),o("nav",ne,[n("button",{type:"button",class:"people-pager-btn",disabled:a.value<=1,onClick:i[0]||(i[0]=e=>f(a.value-1))},"‹ পূর্ববর্তী",8,te),(t(!0),o(g,null,m(h.value,e=>(t(),o("button",{key:e,type:"button",class:N(["people-pager-num",{active:e===a.value}]),onClick:u=>f(e)},p(e),11,oe))),128)),n("button",{type:"button",class:"people-pager-btn",disabled:a.value>=h.value,onClick:i[1]||(i[1]=e=>f(a.value+1))},"পরবর্তী ›",8,le)])):b("",!0)])])],64))}};export{re as default};
