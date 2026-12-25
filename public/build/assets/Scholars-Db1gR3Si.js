import{q as t,B as r,G as d,U as g,u as n,x as e,F as c,A as m,y as l,p as s}from"./index-BFn0Aatl.js";import{_ as x}from"./PageStyle-D0xuZYec.js";const f=`.scholars-panel {
    background: #fff;
    padding: 22px 18px 28px;
    margin: 12px 0 28px;
    box-shadow: #000 0 0 3px;
}

.scholars-heading {
    margin: 0 0 6px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 28px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.scholars-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.scholars-heading::before {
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

.scholars-sub {
    text-align: center;
    color: #6b7785;
    font-size: 14px;
    margin: 18px 0 22px;
}

.scholars-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.scholar-card {
    display: grid;
    grid-template-columns: 120px minmax(0, 1fr);
    gap: 14px;
    border: 1px solid #d7dee7;
    border-radius: 8px;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 2px 10px rgba(11, 61, 110, 0.06);
    transition: transform .2s, box-shadow .2s;
}

.scholar-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(11, 61, 110, 0.12);
}

.scholar-photo {
    display: block;
    background: #e8eef5;
    min-height: 150px;
}

.scholar-photo img {
    width: 100%;
    height: 100%;
    min-height: 150px;
    object-fit: cover;
    object-position: top;
    display: block;
}

.scholar-body {
    padding: 14px 14px 14px 0;
    min-width: 0;
}

.scholar-body h2 {
    margin: 0 0 10px;
    color: #0b3d6e;
    font-size: 18px;
    font-weight: 700;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    line-height: 1.35;
}

.scholar-meta {
    list-style: none;
    margin: 0 0 10px;
    padding: 0;
}

.scholar-meta li {
    display: flex;
    gap: 10px;
    align-items: baseline;
    padding: 4px 0;
    font-size: 13px;
    border-bottom: 1px dashed #e8eef5;
}

.scholar-meta li:last-child {
    border-bottom: none;
}

.scholar-meta span {
    min-width: 60px;
    color: #6b7785;
    font-weight: 600;
}

.scholar-meta strong {
    color: #f15a22;
    font-weight: 700;
}

.scholar-note {
    margin: 0;
    color: #445;
    font-size: 13px;
    line-height: 1.55;
}

.scholars-empty {
    text-align: center;
    color: #6b7785;
    background: #f8fafc;
    border: 1px dashed #c5d0dc;
    padding: 36px 12px;
}

@media (max-width: 800px) {
    .scholars-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 520px) {
    .scholars-heading {
        font-size: 22px;
    }

    .scholar-card {
        grid-template-columns: 96px minmax(0, 1fr);
    }

    .scholar-photo,
    .scholar-photo img {
        min-height: 120px;
    }
}
`,u={class:"content container"},b={class:"scholars-panel"},y={class:"scholars-heading"},_={key:0,class:"scholars-grid"},k=["href","title"],w=["src","alt"],z={class:"scholar-body"},v={class:"scholar-meta"},A={key:0},S={key:1},B={key:2},V={key:0,class:"scholar-note"},j={key:1,class:"scholars-empty"},h="/uploads/students/stu-b1.jpg",X={__name:"Scholars",props:{title:String,heading:String,people:Array},setup(i){return(N,a)=>(s(),t(c,null,[r(d(g),{title:i.title},null,8,["title"]),r(x,{css:d(f)},null,8,["css"]),n("div",u,[n("div",b,[n("h1",y,e(i.heading),1),a[3]||(a[3]=n("p",{class:"scholars-sub"},"প্রতিষ্ঠানের কৃতি ও কৃতিত্বপূর্ণ ছাত্র-ছাত্রীদের তালিকা",-1)),i.people.length?(s(),t("div",_,[(s(!0),t(c,null,m(i.people,(o,p)=>(s(),t("article",{key:p,class:"scholar-card"},[n("a",{class:"scholar-photo",href:o.photo||h,"data-fancybox":"scholars",title:o.name},[n("img",{src:o.photo||h,alt:o.name,loading:"lazy"},null,8,w)],8,k),n("div",z,[n("h2",null,e(o.name),1),n("ul",v,[o.designation?(s(),t("li",A,[a[0]||(a[0]=n("span",null,"রেজাল্ট",-1)),n("strong",null,e(o.designation),1)])):l("",!0),o.category?(s(),t("li",S,[a[1]||(a[1]=n("span",null,"পরীক্ষা",-1)),n("strong",null,e(o.category),1)])):l("",!0),o.period?(s(),t("li",B,[a[2]||(a[2]=n("span",null,"সাল",-1)),n("strong",null,e(o.period),1)])):l("",!0)]),o.note?(s(),t("p",V,e(o.note),1)):l("",!0)])]))),128))])):(s(),t("p",j,"এখনো কোনো কৃতি ছাত্র-ছাত্রী যোগ করা হয়নি।"))])])],64))}};export{X as default};
