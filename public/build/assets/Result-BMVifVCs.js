import{r as z,w as j,q as s,B as C,G as S,U as E,u as n,x as l,S as P,Q as y,a1 as k,F as u,A as c,L as V,y as B,v as R,j as T,c as p,p as r}from"./index-BFn0Aatl.js";import{_ as q}from"./PageStyle-D0xuZYec.js";const D=`.result-panel {
    background: #fff;
    padding: 18px 14px 24px;
    margin: 10px 0 24px;
    box-shadow: #000 0 0 3px;
}

.result-heading {
    margin: 0 0 6px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 26px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.result-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.result-heading::before {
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

.result-sub {
    text-align: center;
    color: #6b7785;
    font-size: 14px;
    margin: 18px 0 16px;
}

.result-filter {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr)) auto;
    gap: 12px;
    align-items: end;
    background: #f4f8fb;
    border: 1px solid #d7dee7;
    border-radius: 4px;
    padding: 14px;
    margin-bottom: 16px;
}

.result-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    color: #334;
}

.result-field select {
    height: 38px;
    padding: 0 10px;
    border: 1px solid #c5d0dc;
    border-radius: 4px;
    background: #fff;
    font-size: 14px;
    font-weight: 400;
}

.result-field select:focus {
    outline: none;
    border-color: #0b3d6e;
    box-shadow: 0 0 0 2px rgba(11, 61, 110, 0.12);
}

.result-filter-actions {
    display: flex;
    gap: 8px;
}

.result-btn {
    height: 38px;
    padding: 0 14px;
    border: 1px solid #c5d0dc;
    border-radius: 4px;
    background: #fff;
    color: #0b3d6e;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}

.result-btn--primary {
    background: #0b3d6e;
    border-color: #0b3d6e;
    color: #fff;
}

.result-btn--primary:hover {
    background: #072a4d;
}

.result-meta {
    text-align: center;
    color: #666;
    font-size: 13px;
    margin: 0 0 12px;
}

.result-table-wrap {
    overflow-x: auto;
}

.result-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    font-size: 14px;
    margin: 0;
}

.result-table th,
.result-table td {
    border: 1px solid #cfcfcf;
    padding: 8px 10px;
    text-align: center;
    vertical-align: middle;
    height: 50px;
    line-height: 1.35;
}

.result-table thead th {
    background: #0b3d6e;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
    height: 42px;
    padding: 10px 8px;
}

.result-table tbody td {
    color: #222;
    background: #fff;
}

.result-table tbody tr:nth-child(even) td {
    background: #f9fbfd;
}

.result-class {
    font-weight: 600;
    color: #0b3d6e;
}

.result-name {
    text-align: left;
    font-weight: 600;
}

.result-view {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 3px;
    background: #0b3d6e;
    color: #fff !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none !important;
    white-space: nowrap;
}

.result-view:hover {
    background: #f15a22;
    color: #fff !important;
}

.result-empty {
    color: #666;
    height: auto !important;
    padding: 28px 12px !important;
}

.result-pager {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 6px;
    margin-top: 16px;
}

.result-pager-btn,
.result-pager-num {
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

.result-pager-btn:hover:not(:disabled),
.result-pager-num:hover {
    background: #eef5fb;
    border-color: #0b3d6e;
}

.result-pager-num.active {
    background: #0b3d6e;
    border-color: #0b3d6e;
    color: #fff;
}

.result-pager-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

@media (max-width: 800px) {
    .result-filter {
        grid-template-columns: 1fr 1fr;
    }

    .result-filter-actions {
        grid-column: 1 / -1;
    }
}

@media (max-width: 575px) {
    .result-heading {
        font-size: 22px;
    }

    .result-filter {
        grid-template-columns: 1fr;
    }

    .result-table {
        font-size: 12px;
    }

    .result-table th,
    .result-table td {
        padding: 6px;
        height: 44px;
    }
}
`,F={class:"content container"},G={class:"result-panel"},L={class:"result-heading"},X={class:"result-field"},O=["value"],Q={class:"result-field"},H=["value"],I={class:"result-field"},J=["value"],K={class:"result-meta"},W={class:"result-table-wrap"},Y={class:"result-table"},Z={class:"result-class"},nn={class:"result-name"},en=["href"],tn={key:0},ln={key:0,class:"result-pager","aria-label":"পেজিনেশন"},sn=["disabled"],rn=["onClick"],an=["disabled"],f=20,un={__name:"Result",props:{title:String,exams:Array},setup(g){const _=g,x=i=>[...new Set(_.exams.map(e=>e[i]).filter(Boolean))],m=p(()=>({class:x("class"),year:x("year"),name:x("name")})),o=T({class:"",year:"",name:""}),h=z({...o}),a=z(1),d=p(()=>_.exams.filter(i=>Object.entries(h.value).every(([e,t])=>!t||i[e]===t))),b=p(()=>Math.max(1,Math.ceil(d.value.length/f))),M=p(()=>d.value.slice((a.value-1)*f,a.value*f)),A=p(()=>d.value.length?(a.value-1)*f+1:0),N=p(()=>Math.min(a.value*f,d.value.length));j(d,()=>{a.value=1});function U(){h.value={...o}}function $(){o.class="",o.year="",o.name="",h.value={class:"",year:"",name:""}}function v(i){i<1||i>b.value||(a.value=i,window.scrollTo({top:0,behavior:"smooth"}))}return(i,e)=>(r(),s(u,null,[C(S(E),{title:g.title},null,8,["title"]),C(q,{css:S(D)},null,8,["css"]),n("div",F,[n("div",G,[n("h1",L,l(g.title),1),e[15]||(e[15]=n("p",{class:"result-sub"},"শ্রেণী, সাল ও পরীক্ষার নাম দিয়ে স্কুল পরীক্ষার ফলাফল খুঁজুন",-1)),n("form",{class:"result-filter",onSubmit:P(U,["prevent"])},[n("label",X,[e[6]||(e[6]=n("span",null,"শ্রেণী",-1)),y(n("select",{"onUpdate:modelValue":e[0]||(e[0]=t=>o.class=t)},[e[5]||(e[5]=n("option",{value:""},"সব শ্রেণী",-1)),(r(!0),s(u,null,c(m.value.class,t=>(r(),s("option",{key:t,value:t},l(t),9,O))),128))],512),[[k,o.class]])]),n("label",Q,[e[8]||(e[8]=n("span",null,"সাল",-1)),y(n("select",{"onUpdate:modelValue":e[1]||(e[1]=t=>o.year=t)},[e[7]||(e[7]=n("option",{value:""},"সব সাল",-1)),(r(!0),s(u,null,c(m.value.year,t=>(r(),s("option",{key:t,value:t},l(t),9,H))),128))],512),[[k,o.year]])]),n("label",I,[e[10]||(e[10]=n("span",null,"পরীক্ষার নাম",-1)),y(n("select",{"onUpdate:modelValue":e[2]||(e[2]=t=>o.name=t)},[e[9]||(e[9]=n("option",{value:""},"সব পরীক্ষা",-1)),(r(!0),s(u,null,c(m.value.name,t=>(r(),s("option",{key:t,value:t},l(t),9,J))),128))],512),[[k,o.name]])]),n("div",{class:"result-filter-actions"},[e[11]||(e[11]=n("button",{type:"submit",class:"result-btn result-btn--primary"},[n("i",{class:"fa fa-search","aria-hidden":"true"}),V(" খুঁজুন")],-1)),n("button",{type:"button",class:"result-btn",onClick:$},"রিসেট")])],32),n("p",K,"মোট "+l(d.value.length)+" টি · দেখানো হচ্ছে "+l(A.value)+"–"+l(N.value),1),n("div",W,[n("table",Y,[e[14]||(e[14]=n("thead",null,[n("tr",null,[n("th",{width:"7%"},"ক্রমিক"),n("th",{width:"16%"},"শ্রেণী"),n("th",{width:"12%"},"সেকশন"),n("th",{width:"12%"},"শিফট"),n("th",{width:"12%"},"সাল"),n("th",{width:"25%"},"পরীক্ষার নাম"),n("th",{width:"16%"},"দেখুন")])],-1)),n("tbody",null,[(r(!0),s(u,null,c(M.value,(t,w)=>(r(),s("tr",{key:w},[n("td",null,l((a.value-1)*f+w+1),1),n("td",Z,l(t.class),1),n("td",null,l(t.section||"সকল"),1),n("td",null,l(t.shift||"সকল"),1),n("td",null,l(t.year||"—"),1),n("td",nn,l(t.name),1),n("td",null,[n("a",{href:t.url,class:"result-view",target:"_blank",rel:"noopener noreferrer"},[...e[12]||(e[12]=[n("i",{class:"fa fa-eye","aria-hidden":"true"},null,-1),V(" দেখুন ",-1)])],8,en)])]))),128)),d.value.length?B("",!0):(r(),s("tr",tn,[...e[13]||(e[13]=[n("td",{colspan:"7",class:"result-empty"},"কোনো ফলাফল পাওয়া যায়নি।",-1)])]))])])]),b.value>1?(r(),s("nav",ln,[n("button",{type:"button",class:"result-pager-btn",disabled:a.value<=1,onClick:e[3]||(e[3]=t=>v(a.value-1))},"‹ পূর্ববর্তী",8,sn),(r(!0),s(u,null,c(b.value,t=>(r(),s("button",{key:t,type:"button",class:R(["result-pager-num",{active:t===a.value}]),onClick:w=>v(t)},l(t),11,rn))),128)),n("button",{type:"button",class:"result-pager-btn",disabled:a.value>=b.value,onClick:e[4]||(e[4]=t=>v(a.value+1))},"পরবর্তী ›",8,an)])):B("",!0)])])],64))}};export{un as default};
