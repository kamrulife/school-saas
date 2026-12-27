import{j as S,q as i,B as g,G as x,U as V,u as t,x as a,Q as A,R as m,a1 as M,F as b,A as h,S as j,P as B,y as w,v as N,L as y,c as C,p as r}from"./index-Cka0nndY.js";import{_ as O}from"./PageStyle-PiwfL11v.js";const U=`.att-panel {
    background: #fff;
    padding: 18px 14px 24px;
    margin: 10px 0 24px;
    box-shadow: #000 0 0 3px;
}

.att-heading {
    margin: 0 0 6px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 26px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.att-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.att-heading::before {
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

.att-sub {
    text-align: center;
    color: #6b7785;
    font-size: 14px;
    margin: 18px 0 16px;
}

.att-filter {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
    gap: 12px;
    align-items: end;
    background: #f4f8fb;
    border: 1px solid #d7dee7;
    border-radius: 4px;
    padding: 14px;
    margin-bottom: 16px;
}

.att-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    color: #334;
}

.att-field input,
.att-field select {
    height: 38px;
    padding: 0 10px;
    border: 1px solid #c5d0dc;
    border-radius: 4px;
    background: #fff;
    font-size: 14px;
    font-weight: 400;
}

.att-field input:focus,
.att-field select:focus {
    outline: none;
    border-color: #0b3d6e;
    box-shadow: 0 0 0 2px rgba(11, 61, 110, 0.12);
}

.att-filter-actions {
    display: flex;
    gap: 8px;
}

.att-btn {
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

.att-btn--primary {
    background: #0b3d6e;
    border-color: #0b3d6e;
    color: #fff;
}

.att-btn--primary:hover {
    background: #072a4d;
}

.att-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}

.att-stat {
    background: #f4f8fb;
    border: 1px solid #d7dee7;
    border-radius: 4px;
    padding: 12px 10px;
    text-align: center;
}

.att-stat span {
    display: block;
    font-size: 12px;
    color: #6b7785;
    font-weight: 600;
    margin-bottom: 4px;
}

.att-stat strong {
    display: block;
    font-size: 22px;
    color: #0b3d6e;
    font-weight: 700;
    line-height: 1.2;
}

.att-stat.is-present strong { color: #1a7a3c; }
.att-stat.is-absent strong { color: #c0392b; }
.att-stat.is-rate strong { color: #f15a22; }

.att-meta {
    text-align: center;
    color: #666;
    font-size: 13px;
    margin: 0 0 12px;
}

.att-table-wrap {
    overflow-x: auto;
}

.att-table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    font-size: 14px;
    margin: 0;
}

.att-table th,
.att-table td {
    border: 1px solid #cfcfcf;
    padding: 8px 10px;
    text-align: center;
    vertical-align: middle;
    height: 48px;
    line-height: 1.35;
}

.att-table thead th {
    background: #0b3d6e;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
    height: 42px;
    padding: 10px 8px;
}

.att-table tbody td {
    color: #222;
    background: #fff;
}

.att-table tbody tr:nth-child(even) td {
    background: #f9fbfd;
}

.att-class {
    font-weight: 600;
    color: #0b3d6e;
}

.att-pill {
    display: inline-block;
    min-width: 36px;
    padding: 3px 8px;
    border-radius: 3px;
    font-weight: 700;
    font-size: 13px;
}

.att-pill.is-present {
    background: #e8f7ee;
    color: #1a7a3c;
}

.att-pill.is-absent {
    background: #fdecea;
    color: #c0392b;
}

.att-rate {
    font-weight: 700;
}

.att-rate.high { color: #1a7a3c; }
.att-rate.mid { color: #d68910; }
.att-rate.low { color: #c0392b; }

.att-empty {
    color: #666;
    height: auto !important;
    padding: 24px 12px !important;
}

@media (max-width: 720px) {
    .att-filter {
        grid-template-columns: 1fr;
    }

    .att-filter-actions {
        width: 100%;
    }

    .att-filter-actions .att-btn {
        flex: 1;
    }

    .att-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 575px) {
    .att-heading {
        font-size: 22px;
    }

    .att-table {
        font-size: 12px;
    }

    .att-table th,
    .att-table td {
        padding: 6px;
        height: 42px;
    }
}
`,q={class:"content container"},D={class:"att-panel"},E={class:"att-heading"},F={class:"att-field"},L=["value"],R={class:"att-field"},T={key:0,class:"att-summary"},X={class:"att-stat"},_={class:"att-stat is-present"},G={class:"att-stat is-absent"},P={class:"att-stat is-rate"},Q={class:"att-meta"},$={class:"att-table-wrap"},H={class:"att-table"},I={class:"att-class"},J={class:"att-pill is-present"},K={class:"att-pill is-absent"},W={key:0},tt={__name:"Attendance",props:{title:String,rows:Array,classes:Array,filters:Object},setup(l){const d=l,p=S({class:d.filters.class?String(d.filters.class):"",date:d.filters.date}),v=()=>Object.fromEntries(Object.entries({class:p.class||void 0,date:p.date}).filter(([,s])=>s!==void 0&&s!=="")),k=()=>y.get("/student-attendance",v(),{preserveScroll:!0}),z=()=>y.get("/student-attendance",{},{preserveScroll:!0}),u=C(()=>{const s=d.rows.reduce((o,f)=>o+(f.total||0),0),n=d.rows.reduce((o,f)=>o+(f.present||0),0),e=d.rows.reduce((o,f)=>o+(f.absent||0),0);return{total:s,present:n,absent:e,rate:s?Math.round(n/s*100):0}});function c(s){return s.total?Math.round(s.present/s.total*100):0}return(s,n)=>(r(),i(b,null,[g(x(V),{title:l.title},null,8,["title"]),g(O,{css:x(U)},null,8,["css"]),t("div",q,[t("div",D,[t("h1",E,a(l.title||"উপস্থিতি"),1),n[12]||(n[12]=t("p",{class:"att-sub"},"শ্রেণী ও তারিখ অনুযায়ী শিক্ষার্থী হাজিরা তথ্য",-1)),t("form",{class:"att-filter",onSubmit:A(k,["prevent"])},[t("label",F,[n[3]||(n[3]=t("span",null,"শ্রেণী",-1)),m(t("select",{"onUpdate:modelValue":n[0]||(n[0]=e=>p.class=e)},[n[2]||(n[2]=t("option",{value:""},"সব শ্রেণী",-1)),(r(!0),i(b,null,h(l.classes,e=>(r(),i("option",{key:e.id,value:String(e.id)},a(e.name),9,L))),128))],512),[[M,p.class]])]),t("label",R,[n[4]||(n[4]=t("span",null,"তারিখ",-1)),m(t("input",{"onUpdate:modelValue":n[1]||(n[1]=e=>p.date=e),type:"date"},null,512),[[j,p.date]])]),t("div",{class:"att-filter-actions"},[n[5]||(n[5]=t("button",{type:"submit",class:"att-btn att-btn--primary"},[t("i",{class:"fa fa-search","aria-hidden":"true"}),B(" খুঁজুন")],-1)),t("button",{type:"button",class:"att-btn",onClick:z},"রিসেট")])],32),l.rows.length?(r(),i("div",T,[t("div",X,[n[6]||(n[6]=t("span",null,"মোট",-1)),t("strong",null,a(u.value.total),1)]),t("div",_,[n[7]||(n[7]=t("span",null,"উপস্থিত",-1)),t("strong",null,a(u.value.present),1)]),t("div",G,[n[8]||(n[8]=t("span",null,"অনুপস্থিত",-1)),t("strong",null,a(u.value.absent),1)]),t("div",P,[n[9]||(n[9]=t("span",null,"উপস্থিতির হার",-1)),t("strong",null,a(u.value.rate)+"%",1)])])):w("",!0),t("p",Q,"তারিখ: "+a(l.filters.date)+" · "+a(l.rows.length)+"টি সেকশন",1),t("div",$,[t("table",H,[n[11]||(n[11]=t("thead",null,[t("tr",null,[t("th",{width:"8%"},"ক্রমিক"),t("th",{width:"18%"},"শ্রেণী"),t("th",{width:"14%"},"সেকশন"),t("th",{width:"12%"},"মোট"),t("th",{width:"14%"},"উপস্থিত"),t("th",{width:"14%"},"অনুপস্থিত"),t("th",{width:"10%"},"হার"),t("th",{width:"10%"},"তারিখ")])],-1)),t("tbody",null,[(r(!0),i(b,null,h(l.rows,(e,o)=>(r(),i("tr",{key:o},[t("td",null,a(o+1),1),t("td",I,a(e.class||"—"),1),t("td",null,a(e.section||"—"),1),t("td",null,a(e.total),1),t("td",null,[t("span",J,a(e.present),1)]),t("td",null,[t("span",K,a(e.absent),1)]),t("td",null,[t("span",{class:N(["att-rate",{high:c(e)>=80,mid:c(e)>=50&&c(e)<80,low:c(e)<50}])},a(c(e))+"% ",3)]),t("td",null,a(l.filters.date),1)]))),128)),l.rows.length?w("",!0):(r(),i("tr",W,[...n[10]||(n[10]=[t("td",{colspan:"8",class:"att-empty"},"এই তারিখের হাজিরা পাওয়া যায়নি।",-1)])]))])])])])])],64))}};export{tt as default};
