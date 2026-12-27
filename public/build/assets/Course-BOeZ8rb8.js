import{q as l,B as r,G as c,U as h,u as n,x as t,y as g,C as d,P as u,F as b,c as m,p,z as _}from"./index-Cka0nndY.js";import{_ as v}from"./PageStyle-PiwfL11v.js";import{_ as f}from"./site-D0PYIsyC.js";const w=`.course-detail {
    background: #fff;
    margin: 12px 0 28px;
    box-shadow: #000 0 0 3px;
    overflow: hidden;
}

.course-hero {
    position: relative;
    aspect-ratio: 21 / 9;
    background: #0b3d6e;
    overflow: hidden;
}

.course-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.course-hero-price {
    position: absolute;
    right: 18px;
    bottom: 18px;
    background: #f15a22;
    color: #fff;
    font-weight: 800;
    font-size: 18px;
    padding: 8px 14px;
    border-radius: 6px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
}

.course-detail-body {
    padding: 20px 22px 28px;
}

.course-detail-meta {
    margin: 0 0 8px;
}

.course-detail-meta a {
    color: #0b3d6e;
    font-weight: 600;
    text-decoration: none;
    font-size: 13px;
}

.course-detail-meta a:hover {
    color: #f15a22;
}

.course-detail-title {
    margin: 0 0 16px;
    padding-bottom: 12px;
    border-bottom: 2px solid #f15a22;
    color: #0b3d6e;
    font-size: 26px;
    font-weight: 700;
    line-height: 1.35;
    font-family: 'Siyam Rupali', Arial, sans-serif;
}

.course-detail-content {
    color: #333;
    font-size: 14px;
    line-height: 1.75;
    text-align: justify;
}

.course-detail-content p {
    margin: 0 0 12px;
}

.course-enroll {
    margin-top: 24px;
    padding: 18px;
    background: #f4f8fb;
    border: 1px solid #d7dee7;
    border-radius: 6px;
    text-align: center;
}

.course-enroll h2 {
    margin: 0 0 8px;
    color: #0b3d6e;
    font-size: 18px;
}

.course-enroll p {
    margin: 0 0 14px;
    color: #5a6775;
    font-size: 14px;
}

.course-enroll-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 40px;
    padding: 0 22px;
    background: #0b3d6e;
    color: #fff !important;
    border-radius: 4px;
    font-weight: 700;
    text-decoration: none;
}

.course-enroll-btn:hover {
    background: #f15a22;
}

@media (max-width: 700px) {
    .course-hero {
        aspect-ratio: 16 / 9;
    }

    .course-detail-body {
        padding: 14px 12px 20px;
    }

    .course-detail-title {
        font-size: 20px;
    }
}
`,y={class:"content container"},k={class:"course-detail"},z={class:"course-hero"},j=["src","alt"],C={key:0,class:"course-hero-price"},B={class:"course-detail-body"},L={class:"course-detail-meta"},N={class:"course-detail-title"},S=["innerHTML"],T={class:"course-enroll"},V="/site/images/uploads/2025/06/2.jpg",$={__name:"Course",props:{title:String,course:Object},setup(e){const x=_(),s=m(()=>x.props.web.settings),i=o=>o?String(o).includes("৳")?o:`৳ ${o}`:null;return(o,a)=>(p(),l(b,null,[r(c(h),{title:e.title},null,8,["title"]),r(v,{css:c(w)},null,8,["css"]),n("div",y,[n("div",k,[n("div",z,[n("img",{src:e.course.image||V,alt:e.course.title},null,8,j),i(e.course.price)?(p(),l("div",C,t(i(e.course.price)),1)):g("",!0)]),n("div",B,[n("p",L,[r(f,{href:"/courses"},{default:d(()=>[...a[0]||(a[0]=[n("i",{class:"fa fa-th-list","aria-hidden":"true"},null,-1),u(" সব কোর্স",-1)])]),_:1})]),n("h1",N,t(e.course.title),1),n("div",{class:"course-detail-content",innerHTML:e.course.body},null,8,S),n("div",T,[n("h2",null,t(s.value.web_course_enroll_title||"কোর্সে ভর্তি হতে চান?"),1),n("p",null,t(s.value.web_course_enroll_text||"আগ্রহী হলে নিচের বাটনে ক্লিক করে যোগাযোগ করুন।"),1),r(f,{href:s.value.web_course_enroll_url||"/contact",class:"course-enroll-btn"},{default:d(()=>[u(t(s.value.web_course_enroll_button||"এনরোল করুন"),1)]),_:1},8,["href"])])])])])],64))}};export{$ as default};
