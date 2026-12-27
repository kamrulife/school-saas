import{w as N,D as w,ac as B,Y as S,q as a,B as f,G as z,U as V,u as n,x as o,F as b,A as x,C as _,p as t,y as h,P as j,v as M,c as l,r as D,z as E}from"./index-Cka0nndY.js";import{_ as R}from"./PageStyle-PiwfL11v.js";import{_ as v}from"./site-D0PYIsyC.js";import F from"./Theme4Teachers-BLQASUNj.js";const G=`/* Teachers list — 20 per page, row height matching the design */
.teachers-panel {
    background: #fff;
    padding: 18px 14px 24px;
    margin: 10px 0 24px;
    box-shadow: #000 0 0 3px;
}

.teachers-heading {
    margin: 0 0 6px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 26px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.teachers-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.teachers-heading::before {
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

.teachers-meta {
    text-align: center;
    color: #666;
    font-size: 13px;
    margin: 16px 0 12px;
}

.teachers-table-wrap {
    overflow-x: auto;
}

.teachers-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    font-size: 14px;
    margin: 0;
}

.teachers-table th,
.teachers-table td {
    border: 1px solid #cfcfcf;
    padding: 8px 10px;
    text-align: center;
    vertical-align: middle;
    height: 56px;
    line-height: 1.35;
}

.teachers-table thead th {
    background: #0b3d6e;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
    height: 42px;
    padding: 10px 8px;
}

.teachers-table tbody td {
    color: #222;
    background: #fff;
}

.teachers-name a,
.teachers-phone a {
    color: #222;
    text-decoration: none;
}

.teachers-name a:hover,
.teachers-phone a:hover {
    color: #0b3d6e;
    text-decoration: underline;
}

.teachers-photo {
    display: inline-block;
    line-height: 0;
}

.teachers-photo img {
    width: 40px;
    height: 40px;
    object-fit: cover;
    object-position: top;
    display: block;
    border: 1px solid #ddd;
    background: #f5f5f5;
}

.teachers-empty {
    color: #666;
    height: auto !important;
    padding: 20px 12px !important;
}

.teachers-pager {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 6px;
    margin-top: 16px;
}

.teachers-pager-btn,
.teachers-pager-num {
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

.teachers-pager-btn:hover:not(:disabled),
.teachers-pager-num:hover {
    background: #eef5fb;
    border-color: #0b3d6e;
}

.teachers-pager-num.active {
    background: #0b3d6e;
    border-color: #0b3d6e;
    color: #fff;
}

.teachers-pager-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

@media (max-width: 575px) {
    .teachers-heading {
        font-size: 22px;
    }

    .teachers-table {
        font-size: 12px;
    }

    .teachers-table th,
    .teachers-table td {
        padding: 6px;
        height: 48px;
    }

    .teachers-photo img {
        width: 34px;
        height: 34px;
    }
}
`,U={class:"content container"},X={class:"teachers-panel"},q={class:"teachers-heading"},I={class:"teachers-meta"},L={key:0,class:"t3-people-grid"},Y={class:"t3-person-photo"},H=["src","alt"],J={key:0},K={key:1},O={key:0,class:"t3-empty"},Q={key:1,class:"teachers-table-wrap"},W={class:"teachers-table"},Z={class:"teachers-name"},ee={class:"teachers-phone"},ne=["href"],te={key:1},ae={class:"teachers-photo-cell"},se=["src","alt"],oe={key:0},re={key:2,class:"teachers-pager","aria-label":"পেজিনেশন"},le=["disabled"],ce=["onClick"],ie=["disabled"],P="/site/images/uploads/2025/10/Passport-Size-Photo-Schoo-Uniform-214x300.jpg",d=20,ge={__name:"Teachers",props:{title:String,teachers:Array},setup(c){const i=c,k=l(()=>E().props.web?.design),T=l(()=>k.value==="3"),C=l(()=>k.value==="4"),s=D(1),p=l(()=>Math.max(1,Math.ceil(i.teachers.length/d))),y=l(()=>i.teachers.slice((s.value-1)*d,s.value*d)),A=l(()=>i.teachers.length?(s.value-1)*d+1:0),$=l(()=>Math.min(s.value*d,i.teachers.length));N(()=>i.teachers,()=>{s.value=1});function m(u){u<1||u>p.value||(s.value=u,window.scrollTo({top:0,behavior:"smooth"}))}return(u,r)=>C.value?(t(),w(F,B(S({key:0},i)),null,16)):(t(),a(b,{key:1},[f(z(V),{title:c.title},null,8,["title"]),f(R,{css:z(G)},null,8,["css"]),n("div",U,[n("div",X,[n("h2",q,o(c.title),1),n("p",I,"মোট "+o(c.teachers.length)+" জন · দেখানো হচ্ছে "+o(A.value)+"–"+o($.value),1),T.value?(t(),a("div",L,[(t(!0),a(b,null,x(y.value,(e,g)=>(t(),w(v,{key:e.url||g,href:e.url,class:"t3-person-card"},{default:_(()=>[n("span",Y,[n("img",{src:e.photo||P,alt:e.name},null,8,H)]),n("strong",null,o(e.name),1),e.designation?(t(),a("em",J,o(e.designation),1)):h("",!0),e.phone?(t(),a("small",K,o(e.phone),1)):h("",!0)]),_:2},1032,["href"]))),128)),c.teachers.length?h("",!0):(t(),a("p",O,"কোনো শিক্ষক পাওয়া যায়নি।"))])):(t(),a("div",Q,[n("table",W,[r[3]||(r[3]=n("thead",null,[n("tr",null,[n("th",null,"Teacher Name"),n("th",null,"Mobile Number"),n("th",null,"Designation"),n("th",null,"Image")])],-1)),n("tbody",null,[(t(!0),a(b,null,x(y.value,(e,g)=>(t(),a("tr",{key:e.url||g},[n("td",Z,[f(v,{href:e.url},{default:_(()=>[j(o(e.name),1)]),_:2},1032,["href"])]),n("td",ee,[e.phone?(t(),a("a",{key:0,href:`tel:${e.phone}`},o(e.phone),9,ne)):(t(),a("span",te,"—"))]),n("td",null,o(e.designation||"—"),1),n("td",ae,[f(v,{href:e.url,class:"teachers-photo"},{default:_(()=>[n("img",{src:e.photo||P,alt:e.name},null,8,se)]),_:2},1032,["href"])])]))),128)),c.teachers.length?h("",!0):(t(),a("tr",oe,[...r[2]||(r[2]=[n("td",{colspan:"4",class:"teachers-empty"},"কোনো শিক্ষক পাওয়া যায়নি।",-1)])]))])])])),p.value>1?(t(),a("nav",re,[n("button",{type:"button",class:"teachers-pager-btn",disabled:s.value<=1,onClick:r[0]||(r[0]=e=>m(s.value-1))},"‹ পূর্ববর্তী",8,le),(t(!0),a(b,null,x(p.value,e=>(t(),a("button",{key:e,type:"button",class:M(["teachers-pager-num",{active:e===s.value}]),onClick:g=>m(e)},o(e),11,ce))),128)),n("button",{type:"button",class:"teachers-pager-btn",disabled:s.value>=p.value,onClick:r[1]||(r[1]=e=>m(s.value+1))},"পরবর্তী ›",8,ie)])):h("",!0)])])],64))}};export{ge as default};
