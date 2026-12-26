import{q as a,B as v,G as b,U as T,u as e,F as u,A as p,v as r,x as t,L as h,y as g,r as w,c as f,p as l,z as A}from"./index-KCVZzbcW.js";import{_ as S}from"./PageStyle-Bwq0AmbL.js";const N=`/* From the original design: teachers/md-abdul-karim/index.html */
.pinfo {\r\r
    display: table;\r\r
    width: 100%;\r\r
    clear: both;\r\r
  }\r\r
\r\r
  .pinfo ul {\r\r
    padding: 0;\r\r
    margin: 0;\r\r
  }\r\r
\r\r
  .pinfo ul li {\r\r
    list-style: none;\r\r
    padding: 5px;\r\r
    border-bottom: 1px solid #ddd8e5;\r\r
    display: table;\r\r
    width: 100%;\r\r
  }\r\r
\r\r
  .pinfo ul li span {\r\r
    color: #2c3e50;\r\r
    font-weight: bold;\r\r
    width: 188px;\r\r
    float: left;\r\r
  }\r\r
\r\r
  .pinfo ul li span i {\r\r
    margin-right: 5px;\r\r
  }\r\r
\r\r
  th {\r\r
    background-color: #21699d;\r\r
    color: #fff;\r\r
  }\r\r
\r\r
  .red_color {\r\r
    color: red;\r\r
  }\r\r
\r\r
  img.img-responsive.img-thumbnail.teacher_pic {\r\r
    min-height: 200px;\r\r
  }
`,j={class:"",style:{margin:"50px 0"}},D={class:"container student_listing"},P={class:"row"},B={class:"panel panel-default"},C={id:"teacher-tab-wrapper",class:"bootstrap5-isolated"},V={class:"panel-heading",style:{padding:"0","border-bottom":"none"}},z={id:"teacherTabs",class:"nav nav-tabs",role:"tablist"},I=["aria-selected","onClick"],L={class:"panel-body"},q={id:"teacherTabContent",class:"tab-content"},E={class:"row"},F={class:"col-sm-2"},G=["href"],M=["src","alt"],U={class:"col-sm-10"},$={class:"pinfo"},J={key:0,style:{"margin-top":"15px","white-space":"pre-line"}},O={class:"table"},Q={key:0},R={colspan:"5"},Y={class:"pinfo"},H={class:"row"},K={class:"col-sm-8"},_="/site/images/uploads/2025/10/Passport-Size-Photo-Schoo-Uniform-214x300.jpg",ee={__name:"Teacher",props:{title:String,person:Object},setup(n){const o=f(()=>A().props.web?.design==="3"),y=f(()=>o.value?[["home","ব্যক্তিগত তথ্য"],["profile","শিক্ষাগত যোগ্যতা"],["messages","শিক্ষকতা সংক্রান্ত"],["settings","প্রশিক্ষণ"]]:[["home","Personal Information"],["profile","Academic Qualification"],["messages","Teaching Information"],["settings","Training Information"]]),i=w("home"),x={Designation:"পদবী",Name:"নাম",Mobile:"মোবাইল",Email:"ইমেইল","Present Address":"বর্তমান ঠিকানা",Department:"বিভাগ","Designation role":"ধরন","Specialist Area":"বিশেষায়িত ক্ষেত্র","Joining Date":"যোগদানের তারিখ"},m=d=>o.value&&x[d]||d;return(d,c)=>(l(),a(u,null,[v(b(T),{title:n.title},null,8,["title"]),v(S,{css:b(N)},null,8,["css"]),e("section",j,[e("div",D,[c[2]||(c[2]=e("div",{class:"clo-sm-12"},[e("h2",{class:"text-center"},"শিক্ষক পরিচিতি")],-1)),e("div",P,[e("div",B,[e("div",C,[e("div",V,[e("ul",z,[(l(!0),a(u,null,p(y.value,([s,k])=>(l(),a("li",{key:s,class:r(["nav-item",{active:i.value===s}]),role:"presentation"},[e("button",{class:r(["nav-link",{active:i.value===s}]),type:"button",role:"tab","aria-selected":i.value===s,onClick:W=>i.value=s},t(k),11,I)],2))),128))])]),e("div",L,[e("div",q,[e("div",{id:"home",class:r(["tab-pane",{"show active":i.value==="home"}]),role:"tabpanel"},[e("div",E,[e("div",F,[e("a",{class:"fancybox-pop zoom",href:n.person.photo||_,"data-fancybox":"teacher"},[e("img",{src:n.person.photo||_,class:"img-responsive img-thumbnail teacher_pic",alt:n.person.name},null,8,M)],8,G)]),e("div",U,[e("div",$,[e("ul",null,[(l(!0),a(u,null,p(n.person.personal,s=>(l(),a("li",{key:s.label},[e("span",null,[e("i",{class:r(["fa",s.icon])},null,2),h(" "+t(m(s.label)),1)]),h(" "+t(s.value),1)]))),128))])]),n.person.bio?(l(),a("p",J,t(n.person.bio),1)):g("",!0)])])],2),e("div",{id:"profile",class:r(["tab-pane",{"show active":i.value==="profile"}]),role:"tabpanel"},[e("table",O,[e("thead",null,[e("tr",null,[e("th",null,t(o.value?"শিক্ষা":"Education Type"),1),e("th",null,t(o.value?"বিষয়":"Group/Major Subject"),1),e("th",null,t(o.value?"বোর্ড/প্রতিষ্ঠান":"Board/Institute"),1),e("th",null,t(o.value?"জিপিএ/বিভাগ":"GPA/Division"),1),e("th",null,t(o.value?"সাল":"Year"),1)])]),e("tbody",null,[n.person.qualification?(l(),a("tr",Q,[e("td",R,t(n.person.qualification),1)])):g("",!0)])])],2),e("div",{id:"messages",class:r(["tab-pane",{"show active":i.value==="messages"}]),role:"tabpanel"},[e("div",Y,[e("div",H,[c[0]||(c[0]=e("div",{class:"col-sm-4"},[e("div",{class:"thumb"},[e("img",{class:"img-responsive img-thumbnail teacher_pic",src:"/site/images/themes/campus-theme/t_job.jpg",alt:""})])],-1)),e("div",K,[e("ul",null,[(l(!0),a(u,null,p(n.person.teaching,s=>(l(),a("li",{key:s.label},[e("span",null,[e("i",{class:r(["fa",s.icon])},null,2),h(" "+t(m(s.label)),1)]),h(" "+t(s.value),1)]))),128))])])])])],2),e("div",{id:"settings",class:r(["tab-pane",{"show active":i.value==="settings"}]),role:"tabpanel"},[...c[1]||(c[1]=[e("table",{class:"table"},[e("thead",null,[e("tr",null,[e("th",null,"SL No"),e("th",null,"Training Name"),e("th",null,"Training Status")])]),e("tbody")],-1)])],2)])])])])])])])],64))}};export{ee as default};
