import{j,q as o,B as w,G as k,U as S,u as e,x as d,Q as V,R as c,S as N,a1 as b,F as a,A as p,P as $,v as g,D as A,C as P,p as i,y as m,L as h,r as B}from"./index-Cka0nndY.js";import{_ as U}from"./PageStyle-PiwfL11v.js";import{_ as O}from"./site-D0PYIsyC.js";const R=`.students-panel {
    background: #fff;
    padding: 22px 18px 28px;
    margin: 12px 0 28px;
    box-shadow: #000 0 0 3px;
}

.students-heading {
    margin: 0 0 6px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 28px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.students-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.students-heading::before {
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

.students-sub {
    text-align: center;
    color: #6b7785;
    font-size: 14px;
    margin: 18px 0 18px;
}

.students-filter {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr)) auto;
    gap: 12px;
    align-items: end;
    background: #f4f8fb;
    border: 1px solid #d7dee7;
    border-radius: 4px;
    padding: 14px;
    margin-bottom: 16px;
}

.students-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    color: #334;
}

.students-field input,
.students-field select {
    height: 38px;
    padding: 0 10px;
    border: 1px solid #c5d0dc;
    border-radius: 4px;
    background: #fff;
    font-size: 14px;
    font-weight: 400;
}

.students-field input:focus,
.students-field select:focus {
    outline: none;
    border-color: #0b3d6e;
    box-shadow: 0 0 0 2px rgba(11, 61, 110, 0.12);
}

.students-filter-actions {
    display: flex;
    gap: 8px;
}

.students-btn {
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

.students-btn--primary {
    background: #0b3d6e;
    border-color: #0b3d6e;
    color: #fff;
}

.students-btn--primary:hover {
    background: #072a4d;
}

.students-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 14px;
}

.students-meta {
    margin: 0;
    color: #5a6775;
    font-size: 13px;
}

.students-views {
    display: flex;
    gap: 6px;
}

.students-views button {
    width: 34px;
    height: 34px;
    border: 1px solid #c5d0dc;
    border-radius: 4px;
    background: #fff;
    color: #0b3d6e;
    cursor: pointer;
}

.students-views button.active {
    background: #0b3d6e;
    border-color: #0b3d6e;
    color: #fff;
}

.students-list.is-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
}

.students-list.is-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.student-card {
    display: flex;
    flex-direction: column;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    overflow: hidden;
    text-decoration: none;
    color: inherit;
    box-shadow: 0 2px 8px rgba(11, 61, 110, 0.06);
    transition: transform .2s, box-shadow .2s;
}

.student-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(11, 61, 110, 0.12);
}

.students-list.is-list .student-card {
    flex-direction: row;
    align-items: center;
}

.student-photo {
    display: block;
    height: 190px;
    background: #e8eef5;
    overflow: hidden;
}

.students-list.is-list .student-photo {
    width: 64px;
    height: 64px;
    flex: 0 0 64px;
}

.student-photo img {
        width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top;
    display: block;
}

.student-info {
    display: flex;
    flex-direction: column;
    gap: 3px;
    padding: 10px 10px 12px;
    min-width: 0;
}

.students-list.is-list .student-info {
    padding: 10px 14px;
}

.student-info strong {
    color: #0b3d6e;
    font-size: 14px;
    font-weight: 700;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.student-info em {
    font-style: normal;
    color: #f15a22;
    font-size: 12px;
    font-weight: 600;
}

.student-info small {
    color: #6b7785;
    font-size: 11px;
}

.students-list.is-grid .student-info small {
    display: none;
}

.students-empty {
        text-align: center;
    color: #6b7785;
    background: #f8fafc;
    border: 1px dashed #c5d0dc;
    padding: 36px 12px;
}

.students-pager {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 6px;
    margin-top: 20px;
}

.students-pager-btn,
.students-pager-num {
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

.students-pager-num.active {
    background: #0b3d6e;
    border-color: #0b3d6e;
    color: #fff;
}

.students-pager-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

@media (max-width: 1100px) {
    .students-list.is-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}

@media (max-width: 900px) {
    .students-filter {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .students-filter-actions {
        grid-column: 1 / -1;
    }

    .students-list.is-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 575px) {
    .students-heading {
        font-size: 22px;
    }

    .students-filter {
        grid-template-columns: 1fr;
    }

    .students-list.is-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    }
`,T={class:"content container"},D={class:"students-panel"},M={class:"students-heading"},q={class:"students-field"},E={class:"students-field"},F=["value"],L={class:"students-field"},X=["value"],G={class:"students-field"},Q=["value"],Y={class:"students-toolbar"},H={class:"students-meta"},I={class:"students-views"},J={class:"student-photo"},K=["src","alt"],W={class:"student-info"},Z={key:0},_={key:1},nn={key:1,class:"students-empty"},tn={key:2,class:"students-pager","aria-label":"পেজিনেশন"},en=["disabled"],sn=["onClick"],on=["disabled"],dn="/uploads/students/stu-b1.jpg",un={__name:"Students",props:{title:String,students:Array,page:Number,lastPage:Number,filters:Object,options:Object,total:Number},setup(s){const f=s,r=B("grid"),l=j({name:f.filters.name??"",session:f.filters.session??"",class:f.filters.class??"",section:f.filters.section??""}),v=(u={})=>Object.fromEntries(Object.entries({...l,...u}).filter(([,n])=>n!==""&&n!==null&&n!==void 0)),z=()=>h.get("/student",v(),{preserveScroll:!0}),C=()=>h.get("/student",{},{preserveScroll:!0}),x=u=>h.get("/student",v({page:u>1?u:void 0}));return(u,n)=>(i(),o(a,null,[w(k(S),{title:s.title},null,8,["title"]),w(U,{css:k(R)},null,8,["css"]),e("div",T,[e("div",D,[e("h1",M,d(s.title||"ছাত্র-ছাত্রী"),1),n[18]||(n[18]=e("p",{class:"students-sub"},"শ্রেণী, সাল ও নাম দিয়ে খুঁজে দেখুন",-1)),e("form",{class:"students-filter",onSubmit:V(z,["prevent"])},[e("label",q,[n[8]||(n[8]=e("span",null,"নাম",-1)),c(e("input",{"onUpdate:modelValue":n[0]||(n[0]=t=>l.name=t),type:"search",placeholder:"ছাত্র-ছাত্রীর নাম"},null,512),[[N,l.name]])]),e("label",E,[n[10]||(n[10]=e("span",null,"সাল",-1)),c(e("select",{"onUpdate:modelValue":n[1]||(n[1]=t=>l.session=t)},[n[9]||(n[9]=e("option",{value:""},"সব সাল",-1)),(i(!0),o(a,null,p(s.options.sessions,t=>(i(),o("option",{key:t.id,value:t.id},d(t.name),9,F))),128))],512),[[b,l.session]])]),e("label",L,[n[12]||(n[12]=e("span",null,"শ্রেণী",-1)),c(e("select",{"onUpdate:modelValue":n[2]||(n[2]=t=>l.class=t)},[n[11]||(n[11]=e("option",{value:""},"সব শ্রেণী",-1)),(i(!0),o(a,null,p(s.options.classes,t=>(i(),o("option",{key:t.id,value:t.id},d(t.name),9,X))),128))],512),[[b,l.class]])]),e("label",G,[n[14]||(n[14]=e("span",null,"সেকশন",-1)),c(e("select",{"onUpdate:modelValue":n[3]||(n[3]=t=>l.section=t)},[n[13]||(n[13]=e("option",{value:""},"সব সেকশন",-1)),(i(!0),o(a,null,p(s.options.sections,t=>(i(),o("option",{key:t.id,value:t.id},d(t.name),9,Q))),128))],512),[[b,l.section]])]),e("div",{class:"students-filter-actions"},[n[15]||(n[15]=e("button",{type:"submit",class:"students-btn students-btn--primary"},[e("i",{class:"fa fa-search","aria-hidden":"true"}),$(" খুঁজুন")],-1)),e("button",{type:"button",class:"students-btn",onClick:C},"রিসেট")])],32),e("div",Y,[e("p",H,"মোট "+d(s.total??s.students.length)+" জন · পৃষ্ঠা "+d(s.page)+" / "+d(s.lastPage||1),1),e("div",I,[e("button",{type:"button",class:g({active:r.value==="grid"}),title:"গ্রিড",onClick:n[4]||(n[4]=t=>r.value="grid")},[...n[16]||(n[16]=[e("i",{class:"fa fa-th","aria-hidden":"true"},null,-1)])],2),e("button",{type:"button",class:g({active:r.value==="list"}),title:"তালিকা",onClick:n[5]||(n[5]=t=>r.value="list")},[...n[17]||(n[17]=[e("i",{class:"fa fa-list","aria-hidden":"true"},null,-1)])],2)])]),s.students.length?(i(),o("div",{key:0,class:g(["students-list",r.value==="list"?"is-list":"is-grid"])},[(i(!0),o(a,null,p(s.students,(t,y)=>(i(),A(O,{key:y,href:t.url,class:"student-card"},{default:P(()=>[e("span",J,[e("img",{src:t.photo||dn,alt:t.name,loading:"lazy"},null,8,K)]),e("span",W,[e("strong",null,d(t.name),1),e("em",null,"Class: "+d(t.class||"—"),1),t.roll?(i(),o("small",Z,"Roll: "+d(t.roll),1)):m("",!0),t.session?(i(),o("small",_,"Session: "+d(t.session),1)):m("",!0)])]),_:2},1032,["href"]))),128))],2)):(i(),o("p",nn,"কোনো ছাত্র-ছাত্রী পাওয়া যায়নি।")),s.lastPage>1?(i(),o("nav",tn,[e("button",{type:"button",class:"students-pager-btn",disabled:s.page<=1,onClick:n[6]||(n[6]=t=>x(s.page-1))},"‹ পূর্ববর্তী",8,en),(i(!0),o(a,null,p(s.lastPage,t=>(i(),o("button",{key:t,type:"button",class:g(["students-pager-num",{active:t===s.page}]),onClick:y=>x(t)},d(t),11,sn))),128)),e("button",{type:"button",class:"students-pager-btn",disabled:s.page>=s.lastPage,onClick:n[7]||(n[7]=t=>x(s.page+1))},"পরবর্তী ›",8,on)])):m("",!0)])])],64))}};export{un as default};
