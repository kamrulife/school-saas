import{D as r,ab as m,Y as h,q as i,B as l,G as s,U as x,u as a,x as p,y as o,L as d,F as f,c as u,p as n,z as b}from"./index-BFn0Aatl.js";import{_ as y}from"./PageStyle-D0xuZYec.js";import k from"./Theme4Page-XQKQRrm2.js";const w=`/* CMS / notice detail pages — same boxed heading as Message.vue */
.page-detail {
    background: #fff;
    padding: 10px;
    margin: 10px 0 20px;
    box-shadow: #000 0px 0px 3px;
}

.page-detail #allheadCaption {
    margin: 0 0 12px;
    line-height: 25.6px;
}

.page-detail .page-body {
    font-size: 13px;
    line-height: 21px;
    color: #424242;
    text-align: justify;
    font-family: 'Siyam Rupali', Arial;
}

.page-detail .page-body::after {
    content: "";
    display: table;
    clear: both;
}

.page-detail .page-photo {
    float: left;
    width: 260px;
    max-width: 40%;
    height: auto;
    max-height: 300px;
    object-fit: cover;
    object-position: top;
    margin: 0 15px 10px 0;
}

.page-detail .page-body p {
    margin: 0 0 8px;
}

.page-detail .page-date {
    color: #666;
    font-size: 12px;
    margin-bottom: 10px !important;
}

.page-detail .page-file {
    margin-top: 12px !important;
    text-align: left;
}

@media (max-width: 575px) {
    .page-detail .page-photo {
        float: none;
        display: block;
        width: 100%;
        max-width: 260px;
        margin: 0 auto 12px;
    }
}
`,v={class:"content container"},_={class:"page-detail"},B={id:"allheadCaption"},j={class:"page-body"},z=["src","alt"],C={key:1,class:"page-date"},M=["innerHTML"],N={key:2,class:"page-file"},P=["href"],D={__name:"Page",props:{title:String,page:Object},setup(e){const g=e,c=u(()=>b().props.web?.design==="4");return(S,t)=>c.value?(n(),r(k,m(h({key:0},g)),null,16)):(n(),i(f,{key:1},[l(s(x),{title:e.title},null,8,["title"]),l(y,{css:s(w)},null,8,["css"]),a("div",v,[a("div",_,[a("h2",B,p(e.page.title),1),a("div",j,[e.page.image?(n(),i("img",{key:0,class:"page-photo",src:e.page.image,alt:e.page.title},null,8,z)):o("",!0),e.page.date?(n(),i("p",C,[t[0]||(t[0]=a("i",{class:"fa fa-calendar"},null,-1)),d(" "+p(e.page.date),1)])):o("",!0),a("div",{innerHTML:e.page.body},null,8,M),e.page.file?(n(),i("p",N,[a("a",{href:e.page.file,class:"btn btn-primary",target:"_blank",rel:"noopener"},[...t[1]||(t[1]=[a("i",{class:"glyphicon glyphicon-download-alt"},null,-1),d(" ডাউনলোড",-1)])],8,P)])):o("",!0)])])])],64))}};export{D as default};
