import{a0 as _,D as z,ab as X,Y as j,q as a,B as h,G as o,U as S,u as n,x as p,y as r,L as c,S as V,Q as u,R as m,F as B,c as x,p as i,z as U}from"./index-BFn0Aatl.js";import{_ as $}from"./PageStyle-D0xuZYec.js";import q from"./Theme4Contact-CiYNkJRJ.js";const F=`.ct-panel {
    background: #fff;
    padding: 18px 14px 24px;
    margin: 10px 0 24px;
    box-shadow: #000 0 0 3px;
}

.ct-heading {
    margin: 0 0 6px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 26px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.ct-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.ct-heading::before {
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

.ct-sub {
    text-align: center;
    color: #6b7785;
    font-size: 14px;
    margin: 18px 0 18px;
}

.ct-map {
    margin-bottom: 18px;
    border: 1px solid #d7dee7;
    border-radius: 4px;
    overflow: hidden;
    background: #e8eef5;
}

.ct-map iframe {
    display: block;
    width: 100%;
    height: 320px;
    border: 0;
}

.ct-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(260px, 0.9fr);
    gap: 16px;
    align-items: start;
}

.ct-card {
    border: 1px solid #d7dee7;
    border-radius: 4px;
    background: #fff;
    padding: 16px;
}

.ct-card-title {
    margin: 0 0 14px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e8eef5;
    font-size: 18px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
}

.ct-card-title i {
    margin-right: 6px;
    color: #f15a22;
}

.ct-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.ct-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    color: #334;
}

.ct-field--full {
    grid-column: 1 / -1;
}

.ct-field em {
    color: #c0392b;
    font-style: normal;
}

.ct-field input,
.ct-field textarea {
    width: 100%;
    padding: 9px 11px;
    border: 1px solid #c5d0dc;
    border-radius: 4px;
    background: #fff;
    font-size: 14px;
    font-weight: 400;
    color: #222;
    box-sizing: border-box;
}

.ct-field input {
    height: 40px;
}

.ct-field textarea {
    resize: vertical;
    min-height: 120px;
    line-height: 1.5;
}

.ct-field input:focus,
.ct-field textarea:focus {
    outline: none;
    border-color: #0b3d6e;
    box-shadow: 0 0 0 2px rgba(11, 61, 110, 0.12);
}

.ct-actions {
    grid-column: 1 / -1;
    display: flex;
    justify-content: flex-end;
}

.ct-btn {
    height: 40px;
    padding: 0 18px;
    border: none;
    border-radius: 4px;
    background: #0b3d6e;
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.ct-btn:hover:not(:disabled) {
    background: #072a4d;
}

.ct-btn:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.ct-alert {
    padding: 10px 12px;
    margin-bottom: 12px;
    border-radius: 4px;
    font-size: 13px;
    font-weight: 600;
}

.ct-alert--ok {
    background: #e8f7ee;
    border: 1px solid #b7e0c4;
    color: #1a7a3c;
}

.ct-alert--err {
    background: #fdecea;
    border: 1px solid #f5c6c0;
    color: #c0392b;
}

.ct-info {
    background: #f4f8fb;
}

.ct-school {
    margin: 0 0 14px;
    font-size: 16px;
    font-weight: 800;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    line-height: 1.4;
}

.ct-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.ct-list li {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    padding: 10px 12px;
    background: #fff;
    border: 1px solid #d7dee7;
    border-radius: 4px;
}

.ct-list i {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #0b3d6e;
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    flex-shrink: 0;
    margin-top: 2px;
}

.ct-list span {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #6b7785;
    margin-bottom: 2px;
}

.ct-list strong {
    display: block;
    font-size: 14px;
    font-weight: 600;
    color: #222;
    line-height: 1.45;
}

.ct-list a {
    color: #0b3d6e;
    text-decoration: none;
}

.ct-list a:hover {
    color: #f15a22;
    text-decoration: underline;
}

.ct-pre {
    white-space: pre-line;
}

.ct-social {
    display: flex;
    gap: 8px;
    margin-top: 16px;
}

.ct-social a {
    width: 36px;
    height: 36px;
    border-radius: 4px;
    background: #0b3d6e;
    color: #fff !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-decoration: none !important;
    font-size: 15px;
}

.ct-social a:hover {
    background: #f15a22;
}

@media (max-width: 800px) {
    .ct-grid {
        grid-template-columns: 1fr;
    }

    .ct-form {
        grid-template-columns: 1fr;
    }

    .ct-heading {
        font-size: 22px;
    }

    .ct-map iframe {
        height: 240px;
    }
}
`,N={class:"content container"},R={class:"ct-panel"},T={class:"ct-heading"},A={key:0,class:"ct-map"},D=["src"],E={class:"ct-grid"},P={class:"ct-card"},C={key:0,class:"ct-alert ct-alert--ok"},M={key:1,class:"ct-alert ct-alert--err"},Y={class:"ct-field"},G={class:"ct-field"},L={class:"ct-field"},O={class:"ct-field"},Q={class:"ct-field ct-field--full"},H={class:"ct-actions"},I=["disabled"],J={class:"ct-card ct-info"},K={class:"ct-school"},W={class:"ct-list"},Z={key:0},nn={class:"ct-pre"},en={key:1},tn=["href"],on={key:2},ln=["href"],an={key:0,class:"ct-social"},sn=["href"],rn=["href"],fn={__name:"Contact",props:{title:String,map:String},setup(f){const y=f,g=U(),k=x(()=>g.props.web?.design==="4"),l=x(()=>g.props.web?.settings??{}),w=x(()=>g.props.web?.name??""),b=x(()=>g.props.flash?.success),t=_({name:"",email:"",phone:"",subject:"",message:""});function v(){t.transform(d=>({name:d.name,email:d.email,message:[d.subject&&`বিষয়: ${d.subject}`,d.phone&&`মোবাইল: ${d.phone}`,d.message].filter(Boolean).join(`

`)})).post("/contact",{preserveScroll:!0,onSuccess:()=>t.reset()})}return(d,e)=>k.value?(i(),z(q,X(j({key:0},y)),null,16)):(i(),a(B,{key:1},[h(o(S),{title:f.title},null,8,["title"]),h($,{css:o(F)},null,8,["css"]),n("div",N,[n("div",R,[n("h1",T,p(f.title||"যোগাযোগ"),1),e[21]||(e[21]=n("p",{class:"ct-sub"},"প্রশ্ন, মতামত বা তথ্যের জন্য আমাদের সাথে যোগাযোগ করুন",-1)),f.map?(i(),a("div",A,[n("iframe",{src:f.map,title:"মানচিত্র",loading:"lazy",allowfullscreen:"",referrerpolicy:"no-referrer-when-downgrade"},null,8,D)])):r("",!0),n("div",E,[n("section",P,[e[11]||(e[11]=n("h2",{class:"ct-card-title"},[n("i",{class:"fa fa-envelope","aria-hidden":"true"}),c(" বার্তা পাঠান")],-1)),b.value&&!o(t).hasErrors?(i(),a("div",C,p(b.value),1)):r("",!0),o(t).hasErrors?(i(),a("div",M,p(Object.values(o(t).errors)[0]),1)):r("",!0),n("form",{class:"ct-form",onSubmit:V(v,["prevent"])},[n("label",Y,[e[5]||(e[5]=n("span",null,[c("নাম "),n("em",null,"*")],-1)),u(n("input",{"onUpdate:modelValue":e[0]||(e[0]=s=>o(t).name=s),type:"text",required:"",maxlength:"120",placeholder:"আপনার নাম"},null,512),[[m,o(t).name]])]),n("label",G,[e[6]||(e[6]=n("span",null,[c("ইমেইল "),n("em",null,"*")],-1)),u(n("input",{"onUpdate:modelValue":e[1]||(e[1]=s=>o(t).email=s),type:"email",required:"",maxlength:"160",placeholder:"example@email.com"},null,512),[[m,o(t).email]])]),n("label",L,[e[7]||(e[7]=n("span",null,"মোবাইল",-1)),u(n("input",{"onUpdate:modelValue":e[2]||(e[2]=s=>o(t).phone=s),type:"tel",maxlength:"20",placeholder:"01XXXXXXXXX"},null,512),[[m,o(t).phone]])]),n("label",O,[e[8]||(e[8]=n("span",null,"বিষয়",-1)),u(n("input",{"onUpdate:modelValue":e[3]||(e[3]=s=>o(t).subject=s),type:"text",maxlength:"160",placeholder:"বার্তার বিষয়"},null,512),[[m,o(t).subject]])]),n("label",Q,[e[9]||(e[9]=n("span",null,[c("বার্তা "),n("em",null,"*")],-1)),u(n("textarea",{"onUpdate:modelValue":e[4]||(e[4]=s=>o(t).message=s),required:"",maxlength:"5000",rows:"6",placeholder:"আপনার বার্তা লিখুন..."},null,512),[[m,o(t).message]])]),n("div",H,[n("button",{type:"submit",class:"ct-btn",disabled:o(t).processing},[e[10]||(e[10]=n("i",{class:"fa fa-paper-plane","aria-hidden":"true"},null,-1)),c(" "+p(o(t).processing?"পাঠানো হচ্ছে...":"বার্তা পাঠান"),1)],8,I)])],32)]),n("aside",J,[e[20]||(e[20]=n("h2",{class:"ct-card-title"},[n("i",{class:"fa fa-map-marker","aria-hidden":"true"}),c(" ঠিকানা")],-1)),n("p",K,p(w.value),1),n("ul",W,[l.value.web_address?(i(),a("li",Z,[e[13]||(e[13]=n("i",{class:"fa fa-home","aria-hidden":"true"},null,-1)),n("div",null,[e[12]||(e[12]=n("span",null,"ঠিকানা",-1)),n("strong",nn,p(l.value.web_address),1)])])):r("",!0),l.value.web_phone?(i(),a("li",en,[e[15]||(e[15]=n("i",{class:"fa fa-phone","aria-hidden":"true"},null,-1)),n("div",null,[e[14]||(e[14]=n("span",null,"মোবাইল",-1)),n("strong",null,[n("a",{href:`tel:${l.value.web_phone}`},p(l.value.web_phone),9,tn)])])])):r("",!0),l.value.web_email?(i(),a("li",on,[e[17]||(e[17]=n("i",{class:"fa fa-envelope-o","aria-hidden":"true"},null,-1)),n("div",null,[e[16]||(e[16]=n("span",null,"ইমেইল",-1)),n("strong",null,[n("a",{href:`mailto:${l.value.web_email}`},p(l.value.web_email),9,ln)])])])):r("",!0)]),l.value.web_facebook_page||l.value.web_youtube_url?(i(),a("div",an,[l.value.web_facebook_page?(i(),a("a",{key:0,href:l.value.web_facebook_page,target:"_blank",rel:"noopener noreferrer",title:"Facebook"},[...e[18]||(e[18]=[n("i",{class:"fa fa-facebook","aria-hidden":"true"},null,-1)])],8,sn)):r("",!0),l.value.web_youtube_url?(i(),a("a",{key:1,href:l.value.web_youtube_url,target:"_blank",rel:"noopener noreferrer",title:"YouTube"},[...e[19]||(e[19]=[n("i",{class:"fa fa-youtube-play","aria-hidden":"true"},null,-1)])],8,rn)):r("",!0)])):r("",!0)])])])])],64))}};export{fn as default};
