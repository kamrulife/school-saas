import{q as d,B as r,G as g,U as k,u as n,C as y,L as a,x as o,F as u,A as m,y as v,c as h,p as s}from"./index-KCVZzbcW.js";import{_}from"./PageStyle-Bwq0AmbL.js";import{_ as z}from"./site-BYSaoAAF.js";const j=`.student-detail {
    background: #fff;
    margin: 12px 0 28px;
    padding: 0 0 20px;
    box-shadow: #000 0 0 3px;
}

.student-detail-head {
    padding: 16px 18px 14px;
    background: linear-gradient(135deg, #0b3d6e, #1a6ea0);
    color: #fff;
}

.student-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: rgba(255, 255, 255, 0.9) !important;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
}

.student-back:hover {
    color: #fff !important;
}

.student-detail-title {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    line-height: 1.35;
}

.student-detail-body {
    display: grid;
    grid-template-columns: 220px minmax(0, 1fr);
    gap: 20px;
    padding: 20px 18px 8px;
    align-items: start;
}

.student-detail-photo {
    border: 1px solid #d7dee7;
    border-radius: 8px;
    overflow: hidden;
    background: #e8eef5;
    box-shadow: 0 2px 10px rgba(11, 61, 110, 0.08);
}

.student-detail-photo a {
    display: block;
}

.student-detail-photo img {
    width: 100%;
    height: 260px;
    object-fit: cover;
    object-position: top;
    display: block;
}

.student-detail-info {
    display: flex;
    flex-direction: column;
    gap: 16px;
    min-width: 0;
}

.student-block {
    border: 1px solid #d7dee7;
    border-radius: 6px;
    overflow: hidden;
    background: #fff;
}

.student-block h2 {
    margin: 0;
    padding: 10px 14px;
    background: #0b3d6e;
    color: #fff;
    font-size: 15px;
    font-weight: 700;
}

.student-block h2 .fa {
    margin-right: 6px;
    color: #ffd7c2;
}

.student-block dl {
    margin: 0;
}

.student-row {
    display: grid;
    grid-template-columns: 140px minmax(0, 1fr);
    border-top: 1px solid #e8eef5;
}

.student-row:first-child {
    border-top: none;
}

.student-row dt,
.student-row dd {
    margin: 0;
    padding: 10px 14px;
    font-size: 14px;
}

.student-row dt {
    background: #f4f8fb;
    color: #5a6775;
    font-weight: 600;
    border-right: 1px solid #e8eef5;
}

.student-row dd {
    color: #0b3d6e;
    font-weight: 700;
    word-break: break-word;
}

.student-row:nth-child(even) dd {
    background: #fafcfe;
}

.student-detail-note {
    margin: 8px 18px 0;
    padding: 12px 14px;
    text-align: center;
    background: #f4f8fb;
    border: 1px dashed #c5d0dc;
    border-radius: 4px;
    color: #5a6775;
    font-size: 13px;
}

.student-detail-note a {
    color: #0b3d6e;
    font-weight: 700;
}

@media (max-width: 700px) {
    .student-detail-body {
        grid-template-columns: 1fr;
    }

    .student-detail-photo {
        max-width: 220px;
        margin: 0 auto;
    }

    .student-detail-photo img {
        height: 240px;
    }

    .student-row {
        grid-template-columns: 1fr;
    }

    .student-row dt {
        border-right: none;
        border-bottom: 1px solid #e8eef5;
        padding-bottom: 4px;
    }

    .student-row dd {
        padding-top: 4px;
    }

    .student-detail-title {
        font-size: 20px;
    }
}
`,A={class:"content container"},S={class:"student-detail"},V={class:"student-detail-head"},B={class:"student-detail-title"},N={class:"student-detail-body"},C={class:"student-detail-photo"},F=["href"],L=["src","alt"],O={class:"student-detail-info"},R={class:"student-block"},T={class:"student-row"},$={key:0,class:"student-block"},b="/uploads/students/stu-b1.jpg",G={__name:"Student",props:{title:String,student:Object},setup(e){const c=e,p=x=>Object.entries(x||{}).filter(([,t])=>t!=null&&String(t).trim()!==""),w=h(()=>p(c.student.info)),f=h(()=>p(c.student.family));return(x,t)=>(s(),d(u,null,[r(g(k),{title:e.title},null,8,["title"]),r(_,{css:g(j)},null,8,["css"]),n("div",A,[n("div",S,[n("div",V,[r(z,{href:"/student",class:"student-back"},{default:y(()=>[...t[0]||(t[0]=[n("i",{class:"fa fa-arrow-left","aria-hidden":"true"},null,-1),a(" সব ছাত্র-ছাত্রী",-1)])]),_:1}),n("h1",B,o(e.student.name),1)]),n("div",N,[n("div",C,[n("a",{href:e.student.photo||b,"data-fancybox":"student"},[n("img",{src:e.student.photo||b,alt:e.student.name},null,8,L)],8,F)]),n("div",O,[n("section",R,[t[2]||(t[2]=n("h2",null,[n("i",{class:"fa fa-graduation-cap","aria-hidden":"true"}),a(" একাডেমিক তথ্য")],-1)),n("dl",null,[n("div",T,[t[1]||(t[1]=n("dt",null,"নাম",-1)),n("dd",null,o(e.student.name),1)]),(s(!0),d(u,null,m(w.value,([i,l])=>(s(),d("div",{key:i,class:"student-row"},[n("dt",null,o(i),1),n("dd",null,o(l),1)]))),128))])]),f.value.length?(s(),d("section",$,[t[3]||(t[3]=n("h2",null,[n("i",{class:"fa fa-users","aria-hidden":"true"}),a(" পারিবারিক তথ্য")],-1)),n("dl",null,[(s(!0),d(u,null,m(f.value,([i,l])=>(s(),d("div",{key:i,class:"student-row"},[n("dt",null,o(i),1),n("dd",null,o(l),1)]))),128))])])):v("",!0)])]),t[4]||(t[4]=n("div",{class:"student-detail-note"},[a(" সম্পূর্ণ তথ্য দেখতে "),n("a",{href:"/student-login"},"লগইন"),a(" করুন। ")],-1))])])],64))}};export{G as default};
