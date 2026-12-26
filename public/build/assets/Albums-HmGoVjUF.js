import{D as m,ac as v,Y as w,q as l,B as _,G as f,U as z,u as e,x as o,F as i,A as d,C as B,p as n,y as x,L as g,c,z as A}from"./index-KCVZzbcW.js";import{_ as C}from"./PageStyle-Bwq0AmbL.js";import{_ as D}from"./site-BYSaoAAF.js";import N from"./Theme4Albums-CtJ2oq0q.js";const P=`.t2-photo-gallery::after {
    content: "";
    display: block;
    clear: both;
}

.t2-photo-gallery > h2 {
    font-weight: bold;
    font-size: 25px;
    line-height: 1.3;
    margin: 0 0 8px;
}

.t2-photo-gallery > hr {
    margin: 0 0 12px;
    border: 0;
    border-top: 1px solid #ddd;
}

.t2-photo-gallery .gallery {
    margin: 5px;
    border: 1px solid #ccc;
    float: left;
    width: 335px;
    height: 350px;
    padding: 5px;
    box-sizing: border-box;
    background: #fff;
    overflow: hidden;
}

.t2-photo-gallery .gallery:hover {
    border: 1px solid #777;
}

.t2-photo-gallery .gallery img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    display: block;
    margin: 0 0 10px;
}

.t2-photo-gallery .desc {
    padding: 4px 8px;
    margin: 0;
    width: auto;
    text-align: center;
    line-height: 1.45;
    font-size: 14px;
}

.t2-photo-empty {
    clear: both;
    text-align: center;
    color: #666;
}

@media (max-width: 760px) {
    .t2-photo-gallery .gallery {
        float: none;
        width: calc(100% - 10px);
        height: auto;
    }
}
`,T={key:0,class:"content container"},V={class:"t3-gallery-panel"},$={key:0,class:"t3-gallery-grid"},F={class:"t3-gallery-thumb"},L=["src","alt"],S={key:0},U={key:1,class:"t3-gallery-grid"},j=["href","data-caption"],q={class:"t3-gallery-thumb"},E=["src","alt"],G={key:2,class:"t3-empty"},Y={key:1,class:"content container t2-photo-gallery"},H=["href"],I=["src","alt"],J={class:"desc"},K={class:"desc"},M={class:"desc"},O={key:1,class:"t2-photo-empty"},tt={__name:"Albums",props:{title:String,photos:Array,albums:{type:Array,default:()=>[]}},setup(s){const h=s,p=A(),u=c(()=>p.props.web?.design),k=c(()=>u.value==="3"),b=c(()=>u.value==="4"),y=c(()=>h.title||p.props.web?.settings?.web_page_title_albums||"ফটো গ্যালারী");return(Q,a)=>b.value?(n(),m(N,v(w({key:0},h)),null,16)):(n(),l(i,{key:1},[_(f(z),{title:s.title},null,8,["title"]),_(C,{css:f(P)},null,8,["css"]),k.value?(n(),l("div",T,[e("div",V,[e("h2",null,o(y.value),1),s.albums.length?(n(),l("div",$,[(n(!0),l(i,null,d(s.albums,(t,r)=>(n(),m(D,{key:"a-"+r,class:"t3-gallery-card",href:t.url},{default:B(()=>[e("span",F,[t.image?(n(),l("img",{key:0,src:t.image,alt:t.title},null,8,L)):x("",!0)]),e("strong",null,o(t.title),1),t.count?(n(),l("small",S,o(t.count)+" টি ছবি",1)):x("",!0)]),_:2},1032,["href"]))),128))])):s.photos.length?(n(),l("div",U,[(n(!0),l(i,null,d(s.photos,(t,r)=>(n(),l("a",{key:"p-"+r,class:"t3-gallery-card",href:t.image,"data-fancybox":"photos","data-caption":t.title},[e("span",q,[e("img",{src:t.image,alt:t.title},null,8,E)]),e("strong",null,o(t.title),1)],8,j))),128))])):(n(),l("p",G,"এখনো কোনো ছবি যোগ করা হয়নি।"))])])):(n(),l("div",Y,[e("h2",null,o(y.value),1),a[3]||(a[3]=e("hr",null,null,-1)),s.photos.length?(n(!0),l(i,{key:0},d(s.photos,(t,r)=>(n(),l("div",{key:r,class:"gallery"},[e("a",{href:t.image,target:"_blank",rel:"noopener"},[e("img",{src:t.image,alt:t.title},null,8,I)],8,H),e("p",J,[a[0]||(a[0]=e("strong",null,"Photo Title :",-1)),g(" "+o(t.title),1)]),e("p",K,[a[1]||(a[1]=e("strong",null,"Create Date :",-1)),g(" "+o(t.created),1)]),e("p",M,[a[2]||(a[2]=e("strong",null,"Update Date :",-1)),g(" "+o(t.updated),1)])]))),128)):(n(),l("p",O,"এখনো কোনো ছবি যোগ করা হয়নি।"))]))],64))}};export{tt as default};
