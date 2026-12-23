import{J as ce,K as ue,E as B,B as k,ab as E,Y as N,q as a,I as v,U as he,u as e,x as n,i as _e,s as T,F as u,A as _,v as M,y as c,G as b,C as f,p as l,z as be,r as S,c as p,n as fe}from"./index-BOubW6B2.js";import{_ as ge}from"./PageStyle-DonRB0oe.js";import{a as ve,_ as g}from"./site-B1Ecj0wH.js";import me from"./Theme2Home-Bo8K6oyz.js";import we from"./Theme3Home-CX4UO4Op.js";import pe from"./Theme4Home-D0qbmtQh.js";import"./GatewayLogo-C8f1cpij.js";import"./_plugin-vue_export-helper-DlAUqK2U.js";const ye=`/* From the original design: index.html */
.facebook-content iframe {
                    width: 100%;
                }

.fbCard {
    background: #fff;
    border: 1px solid #dddfe2;
    border-top: none;
    border-radius: 0 0 8px 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
    overflow: hidden;
    line-height: 1.4;
}

.fbCard a {
    text-decoration: none;
}

.fbCard-cover {
    display: block;
    height: 110px;
    background: linear-gradient(135deg, #1877f2, #0b4fae) center / cover no-repeat;
    position: relative;
}

.fbCard-cover::after {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(to bottom, rgba(0, 0, 0, 0) 55%, rgba(0, 0, 0, .35));
}

.fbCard-profile {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 0 10px;
    margin-top: -30px;
    position: relative;
    z-index: 1;
}

.fbCard-logo {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    border: 3px solid #fff;
    background: #1877f2;
    box-shadow: 0 2px 6px rgba(0, 0, 0, .2);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
}

.fbCard-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    background: #fff;
}

.fbCard-logo .fa {
    color: #fff;
    font-size: 30px;
}

.fbCard-info {
    min-width: 0;
    margin-top: 6px;
}

.fbCard-name {
    display: block;
    color: #1c1e21;
    font-weight: 700;
    font-size: 14px;
    line-height: 1.3;
}

.fbCard-name .fa {
    color: #1877f2;
    font-size: 12px;
}

.fbCard-meta {
    color: #65676b;
    font-size: 12px;
}

.fbCard-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    padding: 10px;
}

.fbCard-btn {
    flex: 1 1 110px;
    text-align: center;
    padding: 6px 4px;
    border-radius: 6px;
    background: #e4e6eb;
    color: #050505 !important;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
    transition: background .2s;
}

.fbCard-btn:hover {
    background: #d8dadf;
}

.fbCard-btn--primary {
    background: #1877f2;
    color: #fff !important;
}

.fbCard-btn--primary:hover {
    background: #166fe5;
}

    .markermenu ul li a {
        font-size: 15px;
        font-weight: 400;
        font-family: 'AdorshoLipi', sans-serif;
    }

    .desktop-header-menu-section,
    .mobile-header-menu-section {
        display: none;
    }

    a#Readmore2,
    a#Readmore,
    a#click {
        display: none;
    }

.visitorBox {
    width: 100%;
    margin-bottom: 20px;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
}

.visitorBox-title {
    margin: 0;
    padding: 10px 12px;
    background: linear-gradient(135deg, var(--web-primary), var(--web-primary-light));
    color: #fff;
    font-size: 15px;
    font-weight: bold;
    text-align: center;
    font-family: 'Siyam Rupali', Arial;
}

.visitorBox-title .fa {
    margin-right: 4px;
}

.visitorBox-body {
    padding: 14px 10px 12px;
    text-align: center;
}

.visitorBox-label {
    font-size: 13px;
    color: #555;
    margin-bottom: 8px;
}

.visitorBox-label .fa {
    color: var(--web-primary);
    margin-right: 3px;
}

.visitorBox-digits {
    display: flex;
    justify-content: center;
    gap: 3px;
    margin-bottom: 12px;
}

.visitorBox-digits span {
    display: inline-block;
    min-width: 26px;
    padding: 6px 0;
    border-radius: 4px;
    background: linear-gradient(180deg, #2b2b2b 0%, #2b2b2b 50%, #111 50%, #111 100%);
    color: #fff;
    font-size: 20px;
    font-weight: bold;
    line-height: 1.1;
    box-shadow: inset 0 -2px 0 rgba(255, 255, 255, 0.08), 0 2px 4px rgba(0, 0, 0, 0.3);
}

.visitorBox-today {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 10px;
    border-radius: 6px;
    background: #eef6f8;
    border: 1px solid #d5e6eb;
    font-size: 13px;
    color: #333;
}

.visitorBox-today .fa {
    color: var(--web-primary);
    margin-right: 3px;
}

.visitorBox-today strong {
    color: var(--web-primary);
    font-size: 16px;
}

.t1-intro {
    margin: 12px;
    background: #fff;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.t1-intro-inner {
    padding: 12px 14px 16px;
}

.t1-intro-body {
    display: flex;
    gap: 14px;
    align-items: flex-start;
}

.t1-intro-body img {
    width: 160px;
    max-width: 38%;
    height: auto;
    object-fit: cover;
    flex: 0 0 auto;
}

.t1-intro-body p {
    margin: 0 0 8px;
    line-height: 1.6;
    color: var(--web-text, #333);
}

.t1-intro-more {
    color: var(--web-primary);
    font-weight: 700;
    text-decoration: none;
}

.t1-intro-more:hover {
    text-decoration: underline;
}

.t1-home-strip .t1-strip-more,
.t1-home-scholars .t1-strip-more {
    display: inline-block;
    margin: 8px 10px 4px;
    color: var(--web-primary);
    font-weight: 700;
    text-decoration: none;
}

.t1-scholar-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    padding: 8px 10px 4px;
}

.t1-scholar {
    display: flex;
    gap: 8px;
    align-items: center;
    min-width: 0;
}

.t1-scholar img {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
    flex: 0 0 48px;
    background: #eee;
}

.t1-scholar strong,
.t1-scholar span {
    display: block;
    line-height: 1.3;
}

.t1-scholar span {
    font-size: 12px;
    color: #555;
}

.cornerBoxes {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    background: #fff;
    padding: 14px;
    margin-top: 10px;
}

.cornerBox {
    background: #eef7fb;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
    overflow: hidden;
}

.cornerBox-title {
    margin: 0;
    padding: 7px 10px;
    color: #fff;
    font-size: 16px;
    font-weight: bold;
    line-height: 1.4;
    font-family: 'Siyam Rupali', Arial;
}

.cornerBox-title .fa {
    font-size: 14px;
    margin-right: 3px;
}

.cornerBox-body {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 10px 10px 12px;
}

.cornerBox-icon {
    width: 80px;
    height: 80px;
    object-fit: contain;
    flex: 0 0 80px;
}

.cornerBox-list {
    list-style: none;
    margin: 0;
    padding: 0;
    flex: 1;
    min-width: 0;
}

.cornerBox-list li {
    position: relative;
    padding-left: 18px;
    font-size: 13px;
    line-height: 21px;
}

.cornerBox-list li::before {
    content: "\\2713";
    position: absolute;
    left: 2px;
    color: #333;
}

.cornerBox-list a {
    color: #222;
    text-decoration: none;
}

.cornerBox-list a:hover {
    color: var(--web-primary);
    text-decoration: underline;
}

/* Side-by-side home boxes: equal height, more-link pinned to bottom */
.scServices {
    align-items: stretch;
}

.scServices > .bottomLeftfoot {
    display: flex;
    flex-direction: column;
}

.scServices > .bottomLeftfoot > a#Readmore2 {
    margin-top: auto;
    align-self: flex-start;
}

@media (max-width: 575px) {
    .cornerBoxes {
        grid-template-columns: 1fr;
    }

    .t1-intro-body {
        flex-direction: column;
    }

    .t1-intro-body img {
        width: 100%;
        max-width: none;
    }

    .t1-scholar-row {
        grid-template-columns: 1fr;
    }
}
`,xe={class:"TechContentTop"},ke={class:"topHolder"},Ce={class:"contentLeftMain"},Be={class:"contentMiddle"},Se={class:"contentOne"},Ae={id:"allheadCaption"},Re={key:0,class:"contentTwo"},Te={id:"container"},$e={class:"lof-main-outer"},ze=["src","alt","loading"],Ie={class:"slider-dots"},Me=["onClick"],je={class:"contentRight"},Le={key:0,class:"topNews"},qe={id:"noticeHead"},Pe={class:"noticeDivision"},Ve={class:"currentevent"},Oe={class:"notice-date"},Xe={class:"notice-day"},Ee={class:"notice-month"},Ne={class:"notice-copy"},Fe={class:"notice-title"},He={class:"notice-year"},De={key:1,class:"digitalContent"},Ge=["src"],Ue={key:0,class:"noticeBar"},We={class:"t1m-tag"},Ze={class:"t1m-scroll"},Je={class:"t1m-track"},Ke=["scrollamount"],Ye={key:1,class:"t1m-apps"},Qe=["src","alt"],et={key:2,class:"t1m-msgs"},tt=["src","alt"],nt={key:1,class:"t1m-fallback"},lt={key:3,class:"t1-intro"},at={class:"t1-intro-inner"},st={id:"allheadCaption"},ot={class:"t1-intro-body"},it=["src","alt"],rt={key:4,class:"contentBottom"},dt={id:"allheadCaption"},ct={id:"Beangladiscrription2"},ut=["src","alt"],ht=["src"],_t={key:0,class:"scServices"},bt={key:0,class:"bottomLeftfoot"},ft={id:"allheadCaption"},gt={class:"managingBoard"},vt={width:"30%"},mt={width:"25%"},wt={width:"45%",style:{"text-align":"center"}},pt={style:{"text-align":"center"}},yt=["src"],xt={key:1,class:"bottomLeftfoot"},kt={id:"allheadCaption"},Ct={class:"teacher-slider-container"},Bt=["src","alt"],St={class:"designation"},At=["src"],Rt={key:1,class:"scServices"},Tt={key:0,class:"bottomLeftfoot"},$t={id:"allheadCaption"},zt={class:"managingBoard"},It={width:"40%"},Mt={width:"40%"},jt={width:"20%"},Lt=["src"],qt={key:1,class:"bottomLeftfoot"},Pt={id:"allheadCaption"},Vt={class:"managingBoard"},Ot={width:"40%"},Xt={width:"20%"},Et={width:"20%"},Nt={width:"20%"},Ft=["src"],Ht={class:"TechContent"},Dt={class:"contentLeftMainll"},Gt={key:0,class:"otherSection t1-home-strip"},Ut={id:"noteheadText"},Wt={class:"linkItemStu"},Zt={key:1,class:"otherSection t1-home-strip"},Jt={id:"noteheadText"},Kt={class:"linkItemStu"},Yt=["href"],Qt={key:2,class:"otherSection t1-home-scholars"},en={id:"noteheadText"},tn={class:"t1-scholar-row"},nn=["src","alt"],ln={key:0},an={key:3,class:"t1m-photos"},sn={class:"t1m-vids-head"},on={class:"t1m-photo-grid"},rn=["src","alt"],dn={key:4,class:"t1m-vids"},cn={class:"t1m-vids-head"},un={class:"t1m-vid-frame"},hn=["src","title"],_n=["onClick"],bn=["src","alt"],fn={key:5,class:"otherSection"},gn={id:"noteheadText"},vn={class:"linkItemStu"},mn={class:"dpartmntf"},wn={class:"notic_board_title",style:{padding:"12px 10px 9px 10px","line-height":"12px",color:"#fff"}},pn={class:"facebook-content",style:{padding:"10px 0"}},yn=["href","target"],xn=["src"],kn={class:"yt-btn-label"},Cn={class:"contentMiddleBot"},Bn={id:"allheadCaptionbc"},Sn={class:"footcontentMiddle"},An={class:"hajira-holder"},Rn={class:"dpartmnt"},Tn={width:"15%"},$n={width:"30%"},zn={width:"20%"},In={width:"35%"},Mn={width:"15%"},jn={width:"30%"},Ln={width:"20%"},qn={width:"35%"},Pn={class:"dpartmnt"},Vn={colspan:"5"},On={key:1,class:"cornerBoxes"},Xn={class:"cornerBox-body"},En=["src","alt"],Nn={class:"cornerBox-list"},Fn={class:"studentHolder"},Hn={key:0,class:"otherSectionLeft"},Dn={id:"noteheadText"},Gn={class:"linkItem"},Un={key:1,class:"visitorBox"},Wn={class:"visitorBox-title"},Zn={class:"visitorBox-body"},Jn={class:"visitorBox-label"},Kn={class:"visitorBox-digits"},Yn={class:"visitorBox-today"},Qn={class:"notic_board_title",style:{padding:"12px 10px 9px 10px","line-height":"12px",color:"#fff"}},el={class:"fbCard"},tl=["href","target"],nl={class:"fbCard-profile"},ll=["href","target"],al=["src"],sl={key:1,class:"fa fa-facebook"},ol={class:"fbCard-info"},il=["href","target"],rl={class:"fbCard-meta"},dl={class:"fbCard-actions"},cl=["href","target"],ul=["href","target"],hl={key:2,class:"contentBottomResults"},_l={class:"bottomLeft"},bl={id:"allheadCaptionb"},fl={colspan:"11"},gl=["src"],vl={class:"bottomRight"},ml=["src","alt"],wl={key:3,class:"extra-content-bottom contentBottomResults"},pl={class:"extra-bottom bottomRight"},yl=["src","alt"],A="/site/images/themes/campus-theme/assets/images/current-theme-img",Y="/icons/icon.svg",$l={__name:"Home",props:{title:String,sliders:Array,events:Array,tickers:Array,messages:Array,governing:Array,harassment:Array,cabinet:Array,teachers:Array,attendance:Object,links:Object,boardResults:Array,hits:Object,today:Object,videos:{type:Array,default:()=>[]},photos:{type:Array,default:()=>[]},notices:{type:Array,default:()=>[]},downloads:{type:Array,default:()=>[]},scholars:{type:Array,default:()=>[]},scholarsTitle:{type:String,default:"কৃতি ছাত্রছাত্রী বৃন্দ"},intro:{type:Object,default:null},paymentGateways:{type:Array,default:()=>[]},donateBanner:{type:String,default:"/site/images/donate-banner.jpg"}},setup(o){const m=o,C=be(),s=p(()=>C.props.web.settings),h=d=>s.value[d]==="1",F=d=>String(d).replace(/\d/g,r=>"০১২৩৪৫৬৭৮৯"[r]),Q=p(()=>Math.max(1,Math.min(10,parseInt(s.value.web_ticker_speed,10)||3))),ee=p(()=>[["teachers",s.value.web_label_teacher_attendance,s.value.web_label_teacher_count],["staff",s.value.web_label_staff_row,s.value.web_label_staff_count]]),H=p(()=>s.value.web_facebook_cover||s.value.web_banner_desktop||s.value.web_banner_mobile),w=p(()=>s.value.web_facebook_page||""),j=p(()=>{const d=String(s.value.web_youtube_video||"").trim(),r=/\.(mp4|webm|ogg)(\?|#|$)/i.test(d)?d:"",t=d.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/))([A-Za-z0-9_-]{11})/);return{file:r,thumb:t?`https://img.youtube.com/vi/${t[1]}/hqdefault.jpg`:""}}),y=S(0);let V,$=0;const z=S(0);let D;const te=p(()=>{const d=m.messages||[];return d.length<=2?d:[d[z.value%d.length],d[(z.value+1)%d.length]]}),ne=p(()=>[...m.tickers||[],...m.tickers||[]]),I=S(0),O=S("");let L;const le=p(()=>{const d=m.videos||[];if(d.length<=2)return d;const r=I.value%d.length;return[d[r],d[(r+1)%d.length]]});function ae(d){const t=`${d?.embed||""} ${d?.url||""}`.match(/(?:embed\/|v=|youtu\.be\/|shorts\/)([A-Za-z0-9_-]{11})/);return t?`https://i.ytimg.com/vi/${t[1]}/hqdefault.jpg`:""}function se(){clearInterval(L),(m.videos?.length||0)>2&&!O.value&&(L=setInterval(()=>{I.value=(I.value+2)%m.videos.length},4e3))}function oe(d){if(!d.embed){d.url&&window.open(d.url,"_blank","noopener");return}O.value=d.embed,clearInterval(L)}const G=p(()=>[...s.value.web_show_services==="1"?m.links?.services||[]:[],...s.value.web_show_logins==="1"?m.links?.logins||[]:[]]);function R(d){const r=m.sliders.length;y.value=(d%r+r)%r}const U=()=>{clearInterval(V),m.sliders.length>1&&(V=setInterval(()=>R(y.value+1),5e3))},W=()=>clearInterval(V);function ie(d){const r=d.changedTouches[0].clientX;$-r>50?R(y.value+1):r-$>50&&R(y.value-1)}const Z=S(null),q=S(0),J=S(0);let K;const re=()=>window.innerWidth<768?2:4;function P(){const d=Z.value?.querySelector(".teacher-slide");J.value=d?q.value*(d.offsetWidth+15):0}function de(){const d=Math.max(0,m.teachers.length-re());q.value=q.value<d?q.value+1:0,P()}return ce(async()=>{["2","3","4"].includes(C.props.web?.design)||(U(),await fe(),P(),K=setInterval(de,5e3),window.addEventListener("resize",P),m.messages.length>2&&(D=setInterval(()=>{z.value=(z.value+1)%m.messages.length},4e3)),se())}),ue(()=>{W(),clearInterval(K),clearInterval(D),clearInterval(L),window.removeEventListener("resize",P)}),(d,r)=>B(C).props.web?.design==="2"?(l(),k(me,E(N({key:0},m)),null,16)):B(C).props.web?.design==="3"?(l(),k(we,E(N({key:1},m)),null,16)):B(C).props.web?.design==="4"?(l(),k(pe,E(N({key:2},m)),null,16)):(l(),a(u,{key:3},[v(B(he),{title:o.title},null,8,["title"]),v(ge,{css:B(ye)},null,8,["css"]),e("div",xe,[e("div",ke,[e("div",Ce,[v(ve)]),e("div",Be,[e("div",Se,[e("h2",Ae,n(B(C).props.web.name),1)]),h("web_show_slider")&&o.sliders.length?(l(),a("div",Re,[e("div",Te,[e("div",{id:"lofslidecontent45",class:"lof-slidecontent",onMouseenter:W,onMouseleave:U,onTouchstartPassive:r[2]||(r[2]=t=>_e($)?$.value=t.touches[0].clientX:$=t.touches[0].clientX),onTouchendPassive:ie},[e("div",$e,[e("button",{class:"lof-previous",onClick:r[0]||(r[0]=t=>R(y.value-1))},"❮"),e("ul",{class:"lof-main-wapper",style:T({transform:`translateX(-${y.value*100}%)`})},[(l(!0),a(u,null,_(o.sliders,(t,i)=>(l(),a("li",{key:i},[e("img",{src:t.image,alt:t.caption,loading:i?"lazy":null},null,8,ze)]))),128))],4),e("button",{class:"lof-next",onClick:r[1]||(r[1]=t=>R(y.value+1))},"❯"),e("div",Ie,[(l(!0),a(u,null,_(o.sliders,(t,i)=>(l(),a("button",{key:i,type:"button",class:M(["slider-dot",{active:i===y.value}]),onClick:x=>R(i)},null,10,Me))),128))])])],32)])])):c("",!0)]),e("div",je,[h("web_show_events")?(l(),a("div",Le,[e("h2",qe,[r[3]||(r[3]=e("i",{class:"fa fa-calendar","aria-hidden":"true"},null,-1)),b(" "+n(s.value.web_title_events),1)]),e("div",Pe,[e("ul",Ve,[(l(!0),a(u,null,_(o.events,(t,i)=>(l(),a("li",{key:i},[v(g,{href:t.url},{default:f(()=>[e("span",Oe,[e("span",Xe,n(t.day),1),e("span",Ee,n(t.month),1)]),e("span",Ne,[e("span",Fe,n(t.title),1),e("span",He,n(t.year),1)])]),_:2},1032,["href"])]))),128))])]),v(g,{class:"notice-more",href:"/event"},{default:f(()=>[b(n(s.value.web_events_more),1)]),_:1})])):c("",!0),h("web_show_digital")?(l(),a("div",De,[e("h2",null,n(s.value.web_digital_title),1),e("img",{class:"digital-art",src:`${A}/digital-content.jpg`,alt:""},null,8,Ge),e("h3",null,[v(g,{href:s.value.web_digital_url,blank:""},{default:f(()=>[b(n(s.value.web_digital_text),1)]),_:1},8,["href"])])])):c("",!0)])]),h("web_show_ticker")&&o.tickers.length?(l(),a("div",Ue,[e("span",We,n(s.value.web_title_ticker_tag||"নোটিশ"),1),e("div",Ze,[e("div",Je,[(l(!0),a(u,null,_(ne.value,(t,i)=>(l(),k(g,{key:"m-"+i,href:t.url},{default:f(()=>[b(n(t.title),1)]),_:2},1032,["href"]))),128))])]),e("marquee",{class:"t1-marquee",behavior:"scroll",scrollamount:Q.value},[(l(!0),a(u,null,_(o.tickers,(t,i)=>(l(),k(g,{key:i,href:t.url,style:{"text-decoration":"none",color:"white"},title:t.title},{default:f(()=>[e("span",null,"***"+n(t.title)+"***",1)]),_:2},1032,["href","title"]))),128))],8,Ke)])):c("",!0),G.value.length?(l(),a("div",Ye,[(l(!0),a(u,null,_(G.value,(t,i)=>(l(),k(g,{key:"app-"+i,href:t.url,blank:"",class:"t1m-app"},{default:f(()=>[t.image?(l(),a("img",{key:0,src:t.image,alt:t.title},null,8,Qe)):c("",!0),e("span",null,n(t.title),1)]),_:2},1032,["href"]))),128))])):c("",!0),h("web_show_messages")&&o.messages.length?(l(),a("div",et,[(l(!0),a(u,null,_(te.value,(t,i)=>(l(),a("article",{key:z.value+"-"+i,class:"t1m-card"},[t.photo?(l(),a("img",{key:0,src:t.photo,alt:t.heading},null,8,tt)):(l(),a("span",nt,n(t.heading?.slice(0,1)),1)),e("h3",null,n(t.heading),1),e("p",null,n(t.excerpt),1),v(g,{href:t.url},{default:f(()=>[b(n(s.value.web_label_read_more||"আরও পড়ুন"),1)]),_:1},8,["href"])]))),128))])):c("",!0),h("web_show_intro")&&o.intro?(l(),a("div",lt,[e("div",at,[e("h2",st,n(o.intro.title),1),e("div",ot,[o.intro.image?(l(),a("img",{key:0,src:o.intro.image,alt:o.intro.title},null,8,it)):c("",!0),e("div",null,[e("p",null,n(o.intro.excerpt),1),v(g,{class:"t1-intro-more",href:o.intro.url},{default:f(()=>[b(n(s.value.web_label_read_more||"আরও পড়ুন"),1)]),_:1},8,["href"])])])])])):c("",!0),h("web_show_messages")&&o.messages.length?(l(),a("div",rt,[(l(!0),a(u,null,_(o.messages,(t,i)=>(l(),a("div",{key:i,class:M(i===0?"bottomLeft":"bottomRight")},[e("h2",dt,n(t.heading),1),e("p",ct,[t.photo?(l(),a("img",{key:0,id:"disImage",src:t.photo,alt:t.heading},null,8,ut)):c("",!0),b(" "+n(t.excerpt)+" ",1),v(g,{href:t.url},{default:f(()=>[e("img",{src:`${A}/more-b.png`,alt:"Read More"},null,8,ht)]),_:1},8,["href"])])],2))),128))])):c("",!0)]),h("web_show_governing")&&o.governing.length||h("web_show_teachers")&&o.teachers.length?(l(),a("div",_t,[h("web_show_governing")&&o.governing.length?(l(),a("div",bt,[e("h2",ft,n(s.value.web_title_governing),1),e("table",gt,[e("tbody",null,[e("tr",null,[e("th",vt,n(s.value.web_label_name),1),e("th",mt,n(s.value.web_label_category),1),e("th",wt,n(s.value.web_label_designation),1)]),(l(!0),a(u,null,_(o.governing,(t,i)=>(l(),a("tr",{key:i},[e("td",null,n(t.name),1),e("td",null,n(t.category),1),e("td",pt,[e("p",null,n(t.designation),1)])]))),128))])]),v(g,{href:"/governing-body",id:"Readmore2"},{default:f(()=>[e("img",{src:`${A}/more-b.png`,alt:"Read More"},null,8,yt)]),_:1})])):c("",!0),h("web_show_teachers")&&o.teachers.length?(l(),a("div",xt,[e("h2",kt,n(s.value.web_title_teachers),1),e("div",Ct,[e("div",{id:"teacherSlider",ref_key:"teacherSlider",ref:Z,class:"teacher-slider",style:T({transform:`translateX(-${J.value}px)`})},[(l(!0),a(u,null,_(o.teachers,(t,i)=>(l(),a("div",{key:i,class:"teacher-slide"},[e("img",{src:t.photo||Y,alt:t.name},null,8,Bt),e("p",null,n(t.name),1),e("div",St,n(t.designation),1)]))),128))],4)]),v(g,{href:"/teachers",id:"Readmore2",style:{"margin-top":"25px",display:"inline-block"}},{default:f(()=>[e("img",{src:`${A}/more-b.png`,alt:"View All Teachers"},null,8,At)]),_:1})])):c("",!0)])):c("",!0),h("web_show_harassment")&&o.harassment.length||h("web_show_cabinet")&&o.cabinet.length?(l(),a("div",Rt,[h("web_show_harassment")&&o.harassment.length?(l(),a("div",Tt,[e("h2",$t,n(s.value.web_title_harassment),1),e("table",zt,[e("tbody",null,[e("tr",null,[e("th",It,n(s.value.web_label_name),1),e("th",Mt,n(s.value.web_label_category),1),e("th",jt,n(s.value.web_label_designation),1)]),(l(!0),a(u,null,_(o.harassment,(t,i)=>(l(),a("tr",{key:i},[e("td",null,n(t.name),1),e("td",null,n(t.category),1),e("td",null,n(t.designation),1)]))),128))])]),v(g,{href:"/harassment-committee",id:"Readmore2"},{default:f(()=>[e("img",{src:`${A}/more-b.png`,alt:"Read More"},null,8,Lt)]),_:1})])):c("",!0),h("web_show_cabinet")&&o.cabinet.length?(l(),a("div",qt,[e("h2",Pt,n(s.value.web_title_cabinet),1),e("table",Vt,[e("tbody",null,[e("tr",null,[e("th",Ot,n(s.value.web_label_name),1),e("th",Xt,n(s.value.web_label_roll),1),e("th",Et,n(s.value.web_label_class),1),e("th",Nt,n(s.value.web_label_designation),1)]),(l(!0),a(u,null,_(o.cabinet,(t,i)=>(l(),a("tr",{key:i},[e("td",null,n(t.name),1),e("td",null,n(t.roll),1),e("td",null,n(t.class_name),1),e("td",null,n(t.designation),1)]))),128))])]),v(g,{href:"/student-cabinet",id:"Readmore2"},{default:f(()=>[e("img",{src:`${A}/more-b.png`,alt:"Read More"},null,8,Ft)]),_:1})])):c("",!0)])):c("",!0),e("div",Ht,[e("div",Dt,[h("web_show_notices")&&o.notices.length?(l(),a("div",Gt,[e("h2",Ut,n(s.value.web_title_notices||"বিজ্ঞপ্তি"),1),e("ul",Wt,[(l(!0),a(u,null,_(o.notices,(t,i)=>(l(),a("li",{key:"n-"+i,class:M(i===o.notices.length-1?"last":"")},[v(g,{href:t.url},{default:f(()=>[b(n(t.title),1)]),_:2},1032,["href"])],2))),128))]),v(g,{href:"/notice",class:"t1-strip-more"},{default:f(()=>[b(n(s.value.web_label_read_more||"আরও পড়ুন"),1)]),_:1})])):c("",!0),h("web_show_downloads")&&o.downloads.length?(l(),a("div",Zt,[e("h2",Jt,n(s.value.web_title_downloads||"ডাউনলোড"),1),e("ul",Kt,[(l(!0),a(u,null,_(o.downloads,(t,i)=>(l(),a("li",{key:"dl-"+i,class:M(i===o.downloads.length-1?"last":"")},[e("a",{href:t.url,target:"_blank",rel:"noopener"},n(t.title),9,Yt)],2))),128))]),v(g,{href:"/downloads",class:"t1-strip-more"},{default:f(()=>[b(n(s.value.web_label_read_more||"আরও পড়ুন"),1)]),_:1})])):c("",!0),h("web_show_scholars")&&o.scholars.length?(l(),a("div",Qt,[e("h2",en,n(o.scholarsTitle||s.value.web_title_scholars||"কৃতি ছাত্রছাত্রী বৃন্দ"),1),e("div",tn,[(l(!0),a(u,null,_(o.scholars.slice(0,8),(t,i)=>(l(),a("article",{key:"sc-"+i,class:"t1-scholar"},[e("img",{src:t.photo||Y,alt:t.name},null,8,nn),e("div",null,[e("strong",null,n(t.name),1),t.designation?(l(),a("span",ln,n(t.designation),1)):c("",!0)])]))),128))]),v(g,{href:"/scholar-students",class:"t1-strip-more"},{default:f(()=>[b(n(s.value.web_label_read_more||"আরও পড়ুন"),1)]),_:1})])):c("",!0),h("web_show_photos")&&o.photos.length?(l(),a("section",an,[e("div",sn,[e("h2",null,n(s.value.web_title_photos||"ফটো গ্যালারী"),1),v(g,{href:"/photo-gallery"},{default:f(()=>[b(n(s.value.web_label_all_photos||"সব ছবি"),1)]),_:1})]),e("div",on,[(l(!0),a(u,null,_(o.photos,(t,i)=>(l(),k(g,{key:"photo-"+i,href:t.url,class:"t1m-photo"},{default:f(()=>[e("img",{src:t.image,alt:t.title},null,8,rn)]),_:2},1032,["href"]))),128))])])):c("",!0),h("web_show_videos")&&o.videos.length?(l(),a("section",dn,[e("div",cn,[e("h2",null,n(s.value.web_title_videos||"ভিডিও গ্যালারী"),1),v(g,{href:"/video-gallery"},{default:f(()=>[b(n(s.value.web_label_all_videos||"সব ভিডিও"),1)]),_:1})]),(l(),a("div",{class:"t1m-vid-row",key:I.value},[(l(!0),a(u,null,_(le.value,(t,i)=>(l(),a("article",{key:I.value+"-"+i,class:"t1m-vid"},[e("div",un,[t.embed&&O.value===t.embed?(l(),a("iframe",{key:0,src:`${t.embed}?autoplay=1&rel=0`,title:t.title,allow:"autoplay; encrypted-media",allowfullscreen:""},null,8,hn)):(l(),a("button",{key:1,type:"button",class:"t1m-vid-hit",onClick:x=>oe(t)},[e("img",{src:ae(t),alt:t.title},null,8,bn),r[4]||(r[4]=e("span",{class:"t1m-play","aria-hidden":"true"},null,-1))],8,_n))]),e("p",null,n(t.title),1)]))),128))]))])):c("",!0),h("web_show_students_corner")&&o.links.students_corner.length?(l(),a("div",fn,[e("h2",gn,n(s.value.web_title_students_corner),1),e("ul",vn,[(l(!0),a(u,null,_(o.links.students_corner,(t,i)=>(l(),a("li",{key:i,class:M(i===o.links.students_corner.length-1?"last":"")},[v(g,{href:t.url,blank:""},{default:f(()=>[b(n(t.title),1)]),_:2},1032,["href"])],2))),128))])])):c("",!0),r[6]||(r[6]=e("br",null,null,-1)),e("div",mn,[e("h3",null,n(o.today.month),1),e("h2",null,n(o.today.day),1),e("h4",null,n(o.today.year),1),e("p",null,n(s.value.web_attendance_note),1)]),h("web_show_youtube")?(l(),a(u,{key:6},[e("div",wn,n(s.value.web_youtube_title),1),e("div",pn,[e("a",{class:"yt-btn",href:s.value.web_youtube_url||"#",target:s.value.web_youtube_url?"_blank":null,rel:"noopener",style:T(j.value.thumb?{backgroundImage:`url('${j.value.thumb}')`}:null)},[j.value.file?(l(),a("video",{key:0,src:j.value.file,autoplay:"",loop:"",muted:"",playsinline:""},null,8,xn)):c("",!0),e("span",kn,[r[5]||(r[5]=e("i",{class:"fa fa-youtube-play","aria-hidden":"true"},null,-1)),b(" "+n(s.value.web_youtube_button||"সাবস্ক্রাইব করুন"),1)])],12,yn)])],64)):c("",!0)]),e("div",Cn,[h("web_show_attendance")?(l(),a(u,{key:0},[e("h2",Bn,n(s.value.web_title_attendance),1),e("div",Sn,[e("div",An,[e("div",Rn,[v(g,{href:"/student-attendance",id:"departMentCaption6"},{default:f(()=>[b(n(s.value.web_label_student_attendance),1)]),_:1}),e("table",null,[e("tbody",null,[e("tr",null,[e("th",Tn,n(s.value.web_label_class),1),e("th",$n,n(s.value.web_label_class_count),1),e("th",zn,n(s.value.web_label_present),1),e("th",In,n(s.value.web_label_date),1)]),(l(!0),a(u,null,_(o.attendance.students,(t,i)=>(l(),a("tr",{key:i},[e("td",Mn,n(t.class),1),e("td",jn,n(t.total),1),e("td",Ln,n(t.present),1),e("td",qn,n(o.attendance.date_bn),1)]))),128))])])]),e("div",Pn,[v(g,{href:"/student-attendance",id:"departMentCaption01"},{default:f(()=>[b(n(s.value.web_label_staff_attendance),1),r[7]||(r[7]=e("br",null,null,-1)),r[8]||(r[8]=b(" ",-1))]),_:1}),e("table",null,[e("tbody",null,[(l(!0),a(u,null,_(ee.value,([t,i,x])=>(l(),a(u,{key:t},[e("tr",null,[e("th",Vn,n(i),1)]),e("tr",null,[e("td",null,n(x),1),e("td",null,n(s.value.web_label_present),1),e("td",null,n(s.value.web_label_leave),1),e("td",null,n(s.value.web_label_absent),1),e("td",null,n(s.value.web_label_date),1)]),e("tr",null,[e("td",null,n(o.attendance[t].total),1),e("td",null,n(o.attendance[t].present),1),e("td",null,n(o.attendance[t].leave),1),e("td",null,n(o.attendance[t].absent),1),e("td",null,n(o.attendance.date),1)])],64))),128))])])])])])],64)):c("",!0),h("web_show_corners")&&o.links.corners?.length?(l(),a("div",On,[(l(!0),a(u,null,_(o.links.corners,(t,i)=>(l(),a("article",{key:"corner-"+i,class:"cornerBox"},[e("h3",{class:"cornerBox-title",style:T({background:t.color||"var(--web-primary)"})},[r[9]||(r[9]=e("i",{class:"fa fa-folder-open","aria-hidden":"true"},null,-1)),b(" "+n(t.title),1)],4),e("div",Xn,[t.icon?(l(),a("img",{key:0,class:"cornerBox-icon",src:t.icon,alt:t.title},null,8,En)):c("",!0),e("ul",Nn,[(l(!0),a(u,null,_(t.items,(x,X)=>(l(),a("li",{key:X},[v(g,{href:x.url,blank:""},{default:f(()=>[b(n(x.title),1)]),_:2},1032,["href"])]))),128))])])]))),128))])):c("",!0)]),e("div",Fn,[o.links.important.length?(l(),a("div",Hn,[e("h2",Dn,n(s.value.web_title_important_links),1),e("ul",Gn,[(l(!0),a(u,null,_(o.links.important,(t,i)=>(l(),a("li",{key:i},[v(g,{href:t.url,blank:""},{default:f(()=>[b(n(t.title),1)]),_:2},1032,["href"])]))),128))])])):c("",!0),h("web_show_counter")?(l(),a("div",Un,[e("h2",Wn,[r[10]||(r[10]=e("i",{class:"fa fa-bar-chart","aria-hidden":"true"},null,-1)),b(" "+n(s.value.web_title_counter),1)]),e("div",Zn,[e("div",Jn,[r[11]||(r[11]=e("i",{class:"fa fa-users","aria-hidden":"true"},null,-1)),b(" "+n(s.value.web_label_visitors),1)]),e("div",Kn,[(l(!0),a(u,null,_(F(String(o.hits.total).padStart(6,"0")),(t,i)=>(l(),a("span",{key:i},n(t),1))),128))]),e("div",Yn,[e("span",null,[r[12]||(r[12]=e("i",{class:"fa fa-eye","aria-hidden":"true"},null,-1)),b(" "+n(s.value.web_label_visitors_today),1)]),e("strong",null,n(F(o.hits.today)),1)])])])):c("",!0),s.value.web_ad_image?(l(),k(g,{key:2,class:"advertisement-link-img",href:s.value.web_ad_url||"#",blank:!!s.value.web_ad_url},{default:f(()=>[e("div",{class:"leftActop",style:T(`background-image:url('${s.value.web_ad_image}'); background-size:100% 100%; border:none; height:210px; margin-bottom:20px;`)},null,4)]),_:1},8,["href","blank"])):c("",!0),h("web_show_facebook")?(l(),a(u,{key:3},[e("div",Qn,n(s.value.web_facebook_title),1),e("div",el,[e("a",{class:"fbCard-cover",href:w.value||"#",target:w.value?"_blank":null,rel:"noopener",style:T(H.value?{backgroundImage:`url('${H.value}')`}:null)},null,12,tl),e("div",nl,[e("a",{class:"fbCard-logo",href:w.value||"#",target:w.value?"_blank":null,rel:"noopener"},[s.value.web_facebook_logo?(l(),a("img",{key:0,src:s.value.web_facebook_logo,alt:""},null,8,al)):(l(),a("i",sl))],8,ll),e("div",ol,[e("a",{class:"fbCard-name",href:w.value||"#",target:w.value?"_blank":null,rel:"noopener"},[b(n(s.value.web_facebook_name||B(C).props.web.name)+" ",1),r[13]||(r[13]=e("i",{class:"fa fa-check-circle"},null,-1))],8,il),e("div",rl,n(s.value.web_facebook_followers||s.value.web_label_facebook_fallback),1)])]),e("div",dl,[e("a",{class:"fbCard-btn fbCard-btn--primary",href:w.value||"#",target:w.value?"_blank":null,rel:"noopener"},[r[14]||(r[14]=e("i",{class:"fa fa-thumbs-up"},null,-1)),b(" "+n(s.value.web_label_facebook_follow),1)],8,cl),e("a",{class:"fbCard-btn",href:w.value||"#",target:w.value?"_blank":null,rel:"noopener"},[r[15]||(r[15]=e("i",{class:"fa fa-external-link"},null,-1)),b(" "+n(s.value.web_label_facebook_open),1)],8,ul)])])],64)):c("",!0)])]),h("web_show_results")&&o.boardResults.length||h("web_show_services")&&o.links.services.length?(l(),a("div",hl,[e("div",_l,[h("web_show_results")&&o.boardResults.length?(l(),a(u,{key:0},[e("h2",bl,n(s.value.web_title_results),1),(l(!0),a(u,null,_(o.boardResults,t=>(l(),a("table",{key:t.exam},[e("tbody",null,[e("tr",null,[e("th",fl,n(t.exam)+" "+n(s.value.web_label_result_suffix),1)]),e("tr",null,[e("td",null,n(s.value.web_label_year),1),e("td",null,n(s.value.web_label_examinees),1),e("td",null,n(s.value.web_label_passed),1),e("td",null,n(s.value.web_label_grade_aplus||"A+"),1),e("td",null,n(s.value.web_label_grade_a||"A"),1),e("td",null,n(s.value.web_label_grade_aminus||"A-"),1),e("td",null,n(s.value.web_label_grade_b||"B"),1),e("td",null,n(s.value.web_label_grade_c||"C"),1),e("td",null,n(s.value.web_label_grade_d||"D"),1),e("td",null,n(s.value.web_label_grade_f||"F"),1),e("td",null,n(s.value.web_label_percent),1)]),(l(!0),a(u,null,_(t.rows,i=>(l(),a("tr",{key:i.year},[e("td",null,n(i.year),1),(l(!0),a(u,null,_(i.cells,(x,X)=>(l(),a("td",{key:X},n(x),1))),128)),e("td",null,n(i.percent),1)]))),128))])]))),128)),v(g,{href:"/exam-results",id:"Readmore"},{default:f(()=>[e("img",{src:`${A}/more-b.png`,alt:"Read More"},null,8,gl)]),_:1})],64)):c("",!0)]),e("div",vl,[h("web_show_services")?(l(!0),a(u,{key:0},_(o.links.services,(t,i)=>(l(),a("div",{key:i,class:"singledown clearfix"},[t.image?(l(),a("img",{key:0,src:t.image,alt:t.title},null,8,ml)):c("",!0),e("h2",null,[v(g,{href:t.url,blank:""},{default:f(()=>[b(n(t.title),1)]),_:2},1032,["href"])])]))),128)):c("",!0)])])):c("",!0),h("web_show_logins")&&o.links.logins.length?(l(),a("div",wl,[e("div",pl,[(l(!0),a(u,null,_(o.links.logins,(t,i)=>(l(),a("div",{key:i,class:"extra-singledown singledown clearfix"},[t.image?(l(),a("img",{key:0,src:t.image,alt:t.title},null,8,yl)):c("",!0),e("h2",null,[v(g,{href:t.url,blank:""},{default:f(()=>[b(n(t.title),1)]),_:2},1032,["href"])])]))),128))])])):c("",!0)],64))}};export{$l as default};
