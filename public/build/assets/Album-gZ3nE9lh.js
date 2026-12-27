import{q as e,B as i,G as r,U as g,u as n,x as s,C as c,P as f,F as d,A as m,p as o}from"./index-Cka0nndY.js";import{_ as x}from"./PageStyle-PiwfL11v.js";import{_ as b}from"./site-D0PYIsyC.js";const u=`.gal-panel {
    background: #fff;
    padding: 18px 14px 24px;
    margin: 10px 0 24px;
    box-shadow: #000 0 0 3px;
}

.gal-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 18px;
    padding-bottom: 14px;
    border-bottom: 1px solid #e8eef5;
}

.gal-heading {
    margin: 0;
    padding-bottom: 14px;
    text-align: center;
    font-size: 26px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.gal-heading--left {
    text-align: left;
    padding-bottom: 0;
}

.gal-heading--left::after,
.gal-heading--left::before {
    display: none;
}

.gal-sub {
    text-align: center;
    color: #6b7785;
    font-size: 14px;
    margin: 8px 0 0;
}

.gal-sub--left {
    text-align: left;
    margin-top: 6px;
}

.gal-back {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 36px;
    padding: 0 12px;
    border: 1px solid #0b3d6e;
    border-radius: 4px;
    background: #fff;
    color: #0b3d6e !important;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none !important;
    white-space: nowrap;
}

.gal-back:hover {
    background: #0b3d6e;
    color: #fff !important;
}

.gal-photos {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}

.gal-photo {
    position: relative;
    display: block;
    aspect-ratio: 1;
    overflow: hidden;
    border: 1px solid #d7dee7;
    border-radius: 4px;
    background: #e8eef5;
}

.gal-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform .3s;
}

.gal-photo:hover img {
    transform: scale(1.06);
}

.gal-num {
    position: absolute;
    top: 8px;
    right: 8px;
    background: rgba(11, 61, 110, 0.88);
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 3px;
}

.gal-zoom {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(11, 61, 110, 0.45);
    color: #fff;
    font-size: 22px;
    opacity: 0;
    transition: opacity .2s;
}

.gal-photo:hover .gal-zoom {
    opacity: 1;
}

.gal-empty {
    text-align: center;
    color: #666;
    background: #f8fafc;
    border: 1px dashed #c5d0dc;
    padding: 36px 12px;
}

@media (max-width: 900px) {
    .gal-photos {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .gal-heading {
        font-size: 20px;
    }

    .gal-photos {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
    }
}
`,h={class:"content container"},y={class:"gal-panel"},k={class:"gal-toolbar"},_={class:"gal-heading gal-heading--left"},w={class:"gal-sub gal-sub--left"},v={key:0,class:"gal-photos"},z=["data-fancybox","href","data-caption"],j=["src","alt"],B={class:"gal-num"},A={key:1,class:"gal-empty"},C={__name:"Album",props:{title:String,album:Object},setup(a){return(N,l)=>(o(),e(d,null,[i(r(g),{title:a.title},null,8,["title"]),i(x,{css:r(u)},null,8,["css"]),n("div",h,[n("div",y,[n("div",k,[n("div",null,[n("h1",_,s(a.album.title),1),n("p",w,"মোট "+s(a.album.count)+" টি ছবি",1)]),i(b,{href:"/photo-gallery",class:"gal-back"},{default:c(()=>[...l[0]||(l[0]=[n("i",{class:"fa fa-arrow-left","aria-hidden":"true"},null,-1),f(" সব অ্যালবাম",-1)])]),_:1})]),a.album.photos.length?(o(),e("div",v,[(o(!0),e(d,null,m(a.album.photos,(t,p)=>(o(),e("a",{key:p,class:"gal-photo","data-fancybox":`gallery-${a.album.id}`,href:t.image,"data-caption":t.caption||a.album.title},[n("img",{src:t.image,alt:t.caption||a.album.title,loading:"lazy"},null,8,j),n("span",B,s(t.number),1),l[1]||(l[1]=n("span",{class:"gal-zoom"},[n("i",{class:"fa fa-search-plus","aria-hidden":"true"})],-1))],8,z))),128))])):(o(),e("p",A,"এই অ্যালবামে এখনো কোনো ছবি নেই।"))])])],64))}};export{C as default};
