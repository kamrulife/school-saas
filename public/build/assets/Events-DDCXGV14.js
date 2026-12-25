import{q as s,B as d,G as u,U as b,u as e,x as i,F as g,A as h,C as o,L as c,D as x,y as m,v as y,p as a}from"./index-BFn0Aatl.js";import{_ as k}from"./PageStyle-D0xuZYec.js";import{_ as l}from"./site-BIwckHs1.js";const w=`/* Events archive — image cards */
.events-panel {
    background: #fff;
    padding: 22px 18px 28px;
    margin: 12px 0 28px;
    box-shadow: #000 0 0 3px;
}

.events-heading {
    margin: 0 0 6px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 28px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.events-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.events-heading::before {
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

.events-sub {
    text-align: center;
    color: #6b7785;
    font-size: 14px;
    margin: 18px 0 22px;
}

.events-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}

.event-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(11, 61, 110, 0.06);
    transition: transform .2s, box-shadow .2s;
    display: flex;
    flex-direction: column;
}

.event-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(11, 61, 110, 0.12);
}

.event-card-media {
    position: relative;
    display: block;
    aspect-ratio: 16 / 10;
    overflow: hidden;
    background: #e8eef5;
}

.event-card-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .35s;
}

.event-card:hover .event-card-media img {
    transform: scale(1.04);
}

.event-card-date {
    position: absolute;
    left: 12px;
    bottom: 12px;
    min-width: 58px;
    background: #0b3d6e;
    color: #fff;
    text-align: center;
    border-radius: 6px;
    padding: 6px 8px 7px;
    line-height: 1.15;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
}

.event-card-date strong {
    display: block;
    font-size: 22px;
    font-weight: 700;
}

.event-card-date em {
    display: block;
    font-style: normal;
    font-size: 12px;
    text-transform: uppercase;
    opacity: 0.92;
}

.event-card-date small {
    display: block;
    font-size: 11px;
    opacity: 0.8;
}

.event-card-body {
    padding: 14px 14px 16px;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.event-card-title {
    margin: 0 0 8px;
    font-size: 16px;
    font-weight: 700;
    line-height: 1.4;
    font-family: 'Siyam Rupali', Arial, sans-serif;
}

.event-card-title a {
    color: #0b3d6e;
    text-decoration: none;
}

.event-card-title a:hover {
    color: #f15a22;
}

.event-card-excerpt {
    margin: 0 0 14px;
    color: #5a6775;
    font-size: 13px;
    line-height: 1.55;
    flex: 1;
}

.event-card-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    align-self: flex-start;
    padding: 7px 12px;
    background: #0b3d6e;
    color: #fff !important;
    border-radius: 4px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.event-card-btn:hover {
    background: #f15a22;
    color: #fff !important;
}

.events-empty {
    text-align: center;
    color: #6b7785;
    padding: 40px 10px;
}

.events-pager {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 6px;
    margin-top: 24px;
}

.events-pager-btn,
.events-pager-num {
    min-width: 34px;
    height: 34px;
    padding: 0 10px;
    border: 1px solid #c5d0dc;
    border-radius: 3px;
    background: #fff;
    color: #0b3d6e !important;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.events-pager-btn:hover,
.events-pager-num:hover {
    background: #eef5fb;
    border-color: #0b3d6e;
}

.events-pager-num.active {
    background: #0b3d6e;
    border-color: #0b3d6e;
    color: #fff !important;
}

@media (max-width: 991px) {
    .events-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 575px) {
    .events-heading {
        font-size: 22px;
    }

    .events-grid {
        grid-template-columns: 1fr;
    }
}
`,z={class:"content container"},_={class:"events-panel"},N={class:"events-heading"},A={key:0,class:"events-grid"},B=["src","alt"],C={class:"event-card-date"},E={class:"event-card-body"},P={class:"event-card-title"},j={class:"event-card-excerpt"},L={key:1,class:"events-empty"},S={key:2,class:"events-pager","aria-label":"পেজিনেশন"},V="/site/images/uploads/2025/06/5.jpeg",F={__name:"Events",props:{title:String,events:Array,page:Number,lastPage:Number},setup(t){const p=f=>f>1?`/event?page=${f}`:"/event";return(f,r)=>(a(),s(g,null,[d(u(b),{title:t.title},null,8,["title"]),d(k,{css:u(w)},null,8,["css"]),e("div",z,[e("div",_,[e("h1",N,i(t.title||"ইভেন্ট"),1),r[3]||(r[3]=e("p",{class:"events-sub"},"আমাদের সকল ইভেন্ট ও কার্যক্রম",-1)),t.events.length?(a(),s("div",A,[(a(!0),s(g,null,h(t.events,(n,v)=>(a(),s("article",{key:v,class:"event-card"},[d(l,{href:n.url,class:"event-card-media"},{default:o(()=>[e("img",{src:n.image||V,alt:n.title,loading:"lazy"},null,8,B),e("span",C,[e("strong",null,i(n.day),1),e("em",null,i(n.month),1),e("small",null,i(n.year),1)])]),_:2},1032,["href"]),e("div",E,[e("h2",P,[d(l,{href:n.url},{default:o(()=>[c(i(n.title),1)]),_:2},1032,["href"])]),e("p",j,i(n.excerpt),1),d(l,{href:n.url,class:"event-card-btn"},{default:o(()=>[...r[0]||(r[0]=[c(" বিস্তারিত পড়ুন ",-1),e("i",{class:"fa fa-angle-right","aria-hidden":"true"},null,-1)])]),_:1},8,["href"])])]))),128))])):(a(),s("p",L,"এখনো কোনো ইভেন্ট যোগ করা হয়নি।")),t.lastPage>1?(a(),s("nav",S,[t.page>1?(a(),x(l,{key:0,class:"events-pager-btn",href:p(t.page-1)},{default:o(()=>[...r[1]||(r[1]=[c("‹ পূর্ববর্তী",-1)])]),_:1},8,["href"])):m("",!0),(a(!0),s(g,null,h(t.lastPage,n=>(a(),x(l,{key:n,class:y(["events-pager-num",{active:n===t.page}]),href:p(n)},{default:o(()=>[c(i(n),1)]),_:2},1032,["class","href"]))),128)),t.page<t.lastPage?(a(),x(l,{key:1,class:"events-pager-btn",href:p(t.page+1)},{default:o(()=>[...r[2]||(r[2]=[c("পরবর্তী ›",-1)])]),_:1},8,["href"])):m("",!0)])):m("",!0)])])],64))}};export{F as default};
