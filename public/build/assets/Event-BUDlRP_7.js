import{q as l,I as d,E as r,U as g,u as n,x as t,G as s,C as c,F as p,A as h,B as m,y as b,p as o}from"./index-BOubW6B2.js";import{_ as u}from"./PageStyle-DonRB0oe.js";import{_ as x}from"./site-B1Ecj0wH.js";const w=`/* Event detail page */
.event-detail {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 280px;
    gap: 20px;
    align-items: start;
    margin: 12px 0 28px;
}

.event-detail-main {
    background: #fff;
    box-shadow: #000 0 0 3px;
    overflow: hidden;
}

.event-hero {
    position: relative;
    aspect-ratio: 21 / 9;
    background: #0b3d6e;
    overflow: hidden;
}

.event-hero img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.event-hero-date {
    position: absolute;
    left: 18px;
    bottom: 18px;
    background: rgba(11, 61, 110, 0.92);
    color: #fff;
    border-radius: 8px;
    padding: 10px 14px;
    text-align: center;
    min-width: 72px;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25);
}

.event-hero-date strong {
    display: block;
    font-size: 28px;
    line-height: 1;
    font-weight: 700;
}

.event-hero-date span {
    display: block;
    margin-top: 4px;
    font-size: 12px;
    text-transform: uppercase;
    opacity: 0.9;
}

.event-detail-body {
    padding: 20px 22px 28px;
}

.event-detail-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 10px 16px;
    margin: 0 0 10px;
    color: #6b7785;
    font-size: 13px;
}

.event-detail-meta .fa {
    color: #f15a22;
    margin-right: 4px;
}

.event-back {
    margin-left: auto;
    color: #0b3d6e !important;
    text-decoration: none;
    font-weight: 600;
}

.event-back:hover {
    color: #f15a22 !important;
}

.event-detail-title {
    margin: 0 0 16px;
    padding-bottom: 12px;
    border-bottom: 2px solid #f15a22;
    color: #0b3d6e;
    font-size: 26px;
    font-weight: 700;
    line-height: 1.35;
    font-family: 'Siyam Rupali', Arial, sans-serif;
}

.event-detail-content {
    color: #333;
    font-size: 14px;
    line-height: 1.75;
    text-align: justify;
}

.event-detail-content p {
    margin: 0 0 12px;
}

.event-detail-content img {
    max-width: 100%;
    height: auto;
    border-radius: 4px;
}

.event-related {
    background: #fff;
    box-shadow: #000 0 0 3px;
    padding: 0 0 8px;
    position: sticky;
    top: 12px;
}

.event-related-title {
    margin: 0;
    padding: 12px 14px;
    background: #0b3d6e;
    color: #fff;
    font-size: 15px;
    font-weight: 700;
}

.event-related-item {
    display: flex;
    gap: 10px;
    padding: 12px 12px;
    border-bottom: 1px solid #e8eef5;
    text-decoration: none;
    color: inherit;
    transition: background .15s;
}

.event-related-item:last-child {
    border-bottom: none;
}

.event-related-item:hover {
    background: #f4f8fb;
}

.event-related-item img {
    width: 72px;
    height: 56px;
    object-fit: cover;
    border-radius: 4px;
    flex: 0 0 72px;
    background: #e8eef5;
}

.event-related-info {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.event-related-date {
    font-size: 11px;
    color: #f15a22;
    font-weight: 700;
}

.event-related-info strong {
    font-size: 13px;
    color: #0b3d6e;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.event-related-info em {
    font-style: normal;
    font-size: 12px;
    color: #6b7785;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

@media (max-width: 991px) {
    .event-detail {
        grid-template-columns: 1fr;
    }

    .event-related {
        position: static;
    }

    .event-hero {
        aspect-ratio: 16 / 9;
    }
}

@media (max-width: 575px) {
    .event-detail-body {
        padding: 14px 12px 20px;
    }

    .event-detail-title {
        font-size: 20px;
    }

    .event-back {
        margin-left: 0;
        width: 100%;
    }
}
`,y={class:"content container"},k={class:"event-detail"},_={class:"event-detail-main"},z={class:"event-hero"},E=["src","alt"],j={class:"event-hero-date"},B={class:"event-detail-body"},L={class:"event-detail-meta"},A={class:"event-detail-title"},C=["innerHTML"],N={key:0,class:"event-related"},V=["src","alt"],H={class:"event-related-info"},S={class:"event-related-date"},f="/site/images/uploads/2025/06/5.jpeg",O={__name:"Event",props:{title:String,event:Object,related:Array},setup(e){return(T,i)=>(o(),l(p,null,[d(r(g),{title:e.title},null,8,["title"]),d(u,{css:r(w)},null,8,["css"]),n("div",y,[n("div",k,[n("div",_,[n("div",z,[n("img",{src:e.event.image||f,alt:e.event.title},null,8,E),n("div",j,[n("strong",null,t(e.event.day),1),n("span",null,t(e.event.month)+" "+t(e.event.year),1)])]),n("div",B,[n("p",L,[i[1]||(i[1]=n("i",{class:"fa fa-calendar","aria-hidden":"true"},null,-1)),s(" "+t(e.event.date)+" ",1),d(x,{href:"/event",class:"event-back"},{default:c(()=>[...i[0]||(i[0]=[n("i",{class:"fa fa-th-list","aria-hidden":"true"},null,-1),s(" সব ইভেন্ট",-1)])]),_:1})]),n("h1",A,t(e.event.title),1),n("div",{class:"event-detail-content",innerHTML:e.event.body},null,8,C)])]),e.related.length?(o(),l("aside",N,[i[2]||(i[2]=n("h2",{class:"event-related-title"},"অন্যান্য ইভেন্ট",-1)),(o(!0),l(p,null,h(e.related,(a,v)=>(o(),m(x,{key:v,href:a.url,class:"event-related-item"},{default:c(()=>[n("img",{src:a.image||f,alt:a.title,loading:"lazy"},null,8,V),n("span",H,[n("span",S,t(a.day)+" "+t(a.month)+" "+t(a.year),1),n("strong",null,t(a.title),1),n("em",null,t(a.excerpt),1)])]),_:2},1032,["href"]))),128))])):b("",!0)])])],64))}};export{O as default};
