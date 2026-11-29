import{r as pt,o as ct,M as _t,i as I,m as l,c as r,b as t,d as C,g as D,w as ut,t as e,x as b,F as q,B as E,f as _,K as L,A as k,y as P,z as M,a as Z,s as X,v as U,j as R,h as mt,p as lt,D as rt,G as vt,q as nt}from"./index.1795947016617.C1slTIxP.js";import{_ as ht}from"./CreatedInfo-B2MU2Vgn.js";import{S as ft}from"./sweetalert2-z6gKu1nJ.js";import{u as gt,_ as bt}from"./usePaginatedFetch-DpBXmTaU.js";import{u as it}from"./useFetch-BkjCa1-d.js";import{f as yt}from"./formatDateTime-DskkF7bh.js";const at={authorizedBy:"Md. Sohel Rana",email:"SNENGINEERINGW@GMAIL.COM",phone:"01721393543"},x=d=>String(d??"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;"),dt=d=>x(d).replace(/\r?\n/g,"<br>"),O=d=>Number(d||0).toLocaleString("en-US",{minimumFractionDigits:2,maximumFractionDigits:2}),$t=d=>Number(d||0).toLocaleString("en-US",{maximumFractionDigits:2}),wt=d=>{if(!d)return"";const[y,v,h]=String(d).slice(0,10).split("-");return`${h}.${v}.${y}`},xt=d=>{const v=(d.items??[]).map(($,a)=>{const w=(Number($.qty)||0)*(Number($.unit_price)||0),i=($.unit_short_name||$.unit_name||"").toUpperCase();return`
            <tr>
                <td class="c">${a+1}</td>
                <td>
                    ${x($.item_name)}
                    ${$.description?`<br>${x($.description)}`:""}
                </td>
                <td class="c">${x(i)}</td>
                <td class="c">${$t($.qty)}</td>
                <td class="r">${O($.unit_price)}</td>
                <td class="r">${O(w)}</td>
            </tr>`}).join(""),h=Number(d.discount_amount)||0,A=Number(d.vat_amount)||0,j=[`<tr><td>Total Amount</td><td class="r">${O(d.total_amount)}</td></tr>`,h>0?`<tr><td>Discount</td><td class="r">- ${O(h)}</td></tr>`:"",A>0?`<tr><td>VAT</td><td class="r">${O(A)}</td></tr>`:"",h>0||A>0?`<tr class="net"><td>Net Total</td><td class="r">${O(d.net_total)}</td></tr>`:""].join(""),z=`Quotation ${d.invoice_number??""}`.trim();return`<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>${x(z)}</title>
<style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    html, body { margin: 0; padding: 0; }
    body { font-family: 'Times New Roman', Times, serif; font-size: 13px; color: #000; }

    /* The header/footer rows of this wrapper table repeat on every printed page
       and keep the content clear of the fixed footer. */
    table.layout { width: 100%; border-collapse: collapse; }
    table.layout > thead > tr > td,
    table.layout > tbody > tr > td,
    table.layout > tfoot > tr > td { padding: 0 16mm; }
    .header-space { height: 22mm; }   /* empty on purpose: room for the printed letterhead */
    .footer-space { height: 36mm; }

    .title { text-align: center; color: #0563c1; text-decoration: underline; font-size: 15px; margin: 0 0 16px; }
    .meta { display: flex; justify-content: space-between; font-weight: bold; margin-bottom: 14px; }
    .to p { margin: 2px 0; }
    .sub { margin: 12px 0 8px; }

    table.items { width: 100%; border-collapse: collapse; margin-top: 6px; }
    table.items th, table.items td { border: 1px solid #000; padding: 4px 6px; vertical-align: middle; }
    table.items th { text-align: center; font-weight: bold; }
    table.items tr { page-break-inside: avoid; }
    .c { text-align: center; }
    .r { text-align: right; }

    table.totals { margin: 8px 0 0 auto; border-collapse: collapse; min-width: 240px; }
    table.totals td { padding: 3px 8px; }
    table.totals tr.net td { font-weight: bold; border-top: 1px solid #000; }

    .notes { margin-top: 12px; }
    .entry-note { margin-top: 8px; font-size: 11px; color: #555; }

    .signs { display: flex; justify-content: space-between; margin-top: 70px; page-break-inside: avoid; }
    .sign { width: 190px; text-align: center; }
    .sign .signer { height: 18px; font-weight: bold; }
    .sign .line { border-top: 1px solid #1f3a8a; padding-top: 3px; font-style: italic; font-weight: bold; color: #1f3a8a; }

    .footer { position: fixed; left: 0; right: 0; bottom: 10mm; padding: 0 16mm; }
    .footer .bar {
        border-top: 4px solid #1f5fc6; padding-top: 6px;
        display: flex; justify-content: space-between;
        font-family: Arial, Helvetica, sans-serif; font-size: 12px; font-weight: 800;
        letter-spacing: 1px; color: #1f5fc6;
    }
</style>
</head>
<body>

<table class="layout">
    <thead><tr><td><div class="header-space"></div></td></tr></thead>

    <tbody><tr><td>
        <h3 class="title">QUOTATION</h3>

        <div class="meta">
            <div>Quotation No- ${x(d.invoice_number)}</div>
            <div>Date: ${x(wt(d.issue_date))}</div>
        </div>

        <div class="to">
            <p>To</p>
            <p>${x(d.customer_name)}</p>
            ${d.customer_address?`<p>${dt(d.customer_address)}</p>`:""}
        </div>

        ${d.description?`<div class="sub">Sub: ${x(d.description)}</div>`:""}

        <table class="items">
            <thead>
                <tr>
                    <th style="width: 40px;">SL</th>
                    <th>Description of Item</th>
                    <th style="width: 70px;">Unit</th>
                    <th style="width: 60px;">Qty</th>
                    <th style="width: 90px;">Unit Rate</th>
                    <th style="width: 110px;">Total Amount</th>
                </tr>
            </thead>
            <tbody>${v}</tbody>
        </table>

        <table class="totals"><tbody>${j}</tbody></table>

        ${d.notes?`<div class="notes"><strong>Note:</strong> ${dt(d.notes)}</div>`:""}

        <div class="entry-note">Created By: ${x(d.created_by_name||"-")} | Created At: ${x(yt(d.created_at))}</div>

        <div class="signs">
            <div class="sign">
                <div class="signer"></div>
                <div class="line">Receiver's Signature</div>
            </div>
            <div class="sign">
                <div class="signer">${x(at.authorizedBy)}</div>
                <div class="line">Authorized Signature</div>
            </div>
        </div>
    </td></tr></tbody>

    <tfoot><tr><td><div class="footer-space"></div></td></tr></tfoot>
</table>

<div class="footer">
    <div class="bar">
        <span>EMAIL: ${x(at.email)}</span>
        <span>CELL PHN NO: ${x(at.phone)}</span>
    </div>
</div>

</body>
</html>`};function kt(d){const y=document.createElement("iframe");y.style.cssText="position:fixed;right:0;bottom:0;width:0;height:0;border:0;",document.body.appendChild(y);const v=y.contentWindow,h=v.document;h.open(),h.write(xt(d)),h.close();const A=()=>setTimeout(()=>y.remove(),500);v.onafterprint=A,setTimeout(()=>{v.focus(),v.print(),setTimeout(()=>y.remove(),6e4)},300)}const Ct={class:"row"},St={class:"col-md-10"},At={class:"row"},Nt={class:"col-md-4"},Tt={class:"form-group mb-3"},Dt={for:"customer_id"},Ut={value:"",disabled:""},Vt=["value"],Ft={key:0,class:"error-msg"},Pt={class:"col-md-4"},qt={class:"form-group mb-3"},Et={for:"quotation_for"},It={value:"",disabled:""},Bt=["value"],Mt={key:0,class:"error-msg"},jt={class:"col-md-4"},zt={class:"form-group mb-3"},Qt={for:"signature_by"},Ot={value:"",disabled:""},Lt=["value"],Rt={key:0,class:"error-msg"},Gt={class:"col-md-4"},Ht={class:"form-group mb-3"},Yt={for:"invoice_number"},Wt={class:"text-muted"},Xt={key:0,class:"error-msg"},Zt={class:"col-md-4"},Kt={class:"form-group mb-3"},Jt={for:"issue_date"},te={key:0,class:"error-msg"},ee={class:"col-md-12"},oe={class:"form-group mb-3"},se={for:"notes"},ne={class:"mb-3"},ae={key:0,class:"error-msg mb-2"},ie={class:"table-responsive"},le={class:"table table-bordered align-middle"},re={style:{width:"180px"}},de={style:{width:"80px"}},ce={style:{width:"110px"}},ue={style:{width:"110px"}},me={style:{width:"110px"},class:"text-end"},pe=["onUpdate:modelValue","onChange"],_e={value:""},ve=["value"],he=["onUpdate:modelValue"],fe={key:0,class:"error-msg"},ge=["onUpdate:modelValue"],be=["onUpdate:modelValue"],ye={key:0,class:"error-msg"},$e=["onUpdate:modelValue"],we={value:""},xe=["value"],ke=["onUpdate:modelValue"],Ce={key:0,class:"error-msg"},Se={class:"text-end fw-bold"},Ae={class:"text-center"},Ne=["disabled","onClick"],Te={class:"row align-items-start"},De={class:"col-md-8"},Ue={class:"row"},Ve={class:"col-md-6"},Fe={class:"form-group mb-3"},Pe={for:"discount_amount"},qe={key:0,class:"error-msg"},Ee={class:"col-md-6"},Ie={class:"form-group mb-3"},Be={for:"vat_amount"},Me={key:0,class:"error-msg"},je={class:"col-md-12"},ze={class:"form-group mb-3"},Qe={for:"file"},Oe={key:0,class:"error-msg"},Le={class:"col-md-4"},Re={class:"table table-sm"},Ge={class:"text-end"},He={class:"text-end"},Ye={class:"text-end"},We={class:"text-end"},Xe={class:"fw-bold border-top"},Ze={class:"text-end"},Ke={class:"row mt-4"},Je={class:"col-md-12 d-flex gap-2"},to=5*1024*1024,eo={__name:"Add",emits:["saved","cancel"],setup(d,{emit:y}){const v=y,h=R(!0),A=()=>{const o=new Date;return new Date(o.getTime()-o.getTimezoneOffset()*6e4).toISOString().slice(0,10)},j=[{id:1,name:"Innovative Engineering"},{id:2,name:"Green Traders"},{id:3,name:"SN Engineering works"},{id:4,name:"Biswas Engineering"},{id:5,name:"NN Engineering"}],z=[{id:1,name:"MD. Ehsanul Haque Dewan"},{id:2,name:"MD. Sohel Rana"}],$=()=>({product_id:"",item_name:"",description:"",qty:1,unit_id:"",unit_price:0,discount:0,vat:0}),a=pt({customer_id:"",quotation_for:"",signature_by:"",invoice_number:"",issue_date:A(),discount_amount:0,vat_amount:0,notes:"",items:[$()]}),w=R(null),i=R({}),B=R(!1),{items:H,fetchData:K}=it("/api/customers",{per_page:100,approved:1}),{items:Y,fetchData:J}=it("/api/products",{per_page:500,active_status:1}),W=R([]),tt=async()=>{var o;try{const{data:s}=await Z.get("/api/asset/lookups/inventory-units");W.value=((o=s.data)==null?void 0:o.units)??[]}catch(s){console.error("Unit load error:",s),X("error",U("Failed to load units."))}},c=o=>{const s=Y.value.find(f=>f.id===o.product_id);s&&(o.item_name=s.name)},p=o=>{w.value=o.target.files[0]||null},N=()=>a.items.push($()),T=o=>{a.items.length>1&&a.items.splice(o,1)},V=o=>(Number(o.qty)||0)*(Number(o.unit_price)||0),F=mt(()=>{const o=a.items.reduce((n,g)=>n+V(g),0),s=Number(a.discount_amount)||0,f=o-s,S=Number(a.vat_amount)||0;return{totalAmount:o,discountAmount:s,subtotalAfterDiscount:f,vatAmount:S,netTotal:f+S}}),et=()=>{const o=new FormData;return o.append("customer_id",a.customer_id),o.append("concern_company_id",a.quotation_for),o.append("signature_by",a.signature_by),o.append("invoice_number",a.invoice_number),o.append("issue_date",a.issue_date),o.append("discount_amount",a.discount_amount??0),o.append("vat_amount",a.vat_amount??0),o.append("notes",a.notes??""),a.items.forEach((s,f)=>{["item_name","description","unit_id","qty","unit_price","discount","vat"].forEach(S=>{o.append(`items[${f}][${S}]`,s[S]??"")})}),w.value&&o.append("file",w.value),o},ot=async()=>{var o,s,f,S,n,g;if(!B.value){if(i.value={},F.value.discountAmount>F.value.totalAmount){i.value={discount_amount:U("The discount cannot be greater than the total amount.")};return}if(w.value&&w.value.size>to){i.value={file:U("The attachment must not be larger than 5 MB.")};return}B.value=!0;try{const{data:m}=await Z.post("/api/quotations",et());X("success",m.message),v("saved")}catch(m){const Q=((s=(o=m.response)==null?void 0:o.data)==null?void 0:s.errors)??((S=(f=m.response)==null?void 0:f.data)==null?void 0:S.data);Q&&typeof Q=="object"&&!Array.isArray(Q)?(i.value=Object.fromEntries(Object.entries(Q).map(([G,st])=>[G,Array.isArray(st)?st[0]:st])),X("error",Object.values(i.value).join(" "))):X("error",((g=(n=m.response)==null?void 0:n.data)==null?void 0:g.message)||U("Failed to save the quotation."))}finally{B.value=!1}}},u=()=>{const o=j.find(G=>String(G.id)===String(a.quotation_for)),s=H.value.find(G=>String(G.id)===String(a.customer_id));if(!o||!s)return"";const f=(o.name||"").replace(/[^A-Za-z]/g,"").toUpperCase().slice(0,2).padEnd(2,"X"),S=(s.name||"").replace(/[^A-Za-z]/g,"").toUpperCase().slice(0,3).padEnd(3,"X"),n=new Date,g=String(n.getFullYear()).slice(-2),m=String(n.getMonth()+1).padStart(2,"0"),Q=String(Math.floor(Math.random()*900)+100);return`${f}-${S}-${g}${m}-${Q}`};return ct(()=>{K(),J(),tt()}),_t(()=>[a.quotation_for,a.customer_id],()=>{h.value&&(a.invoice_number=u())}),(o,s)=>{const f=I("v-btn"),S=I("v-card");return l(),r("div",Ct,[s[14]||(s[14]=t("div",{class:"col-md-1"},null,-1)),t("div",St,[C(S,{style:{padding:"15px",margin:"15px 0px"}},{default:D(()=>[t("form",{onSubmit:ut(ot,["prevent"])},[t("div",At,[t("div",Nt,[t("div",Tt,[t("label",Dt,e(o.$t("Customer:")),1),b(t("select",{id:"customer_id",class:"form-select","onUpdate:modelValue":s[0]||(s[0]=n=>a.customer_id=n),required:""},[t("option",Ut,e(o.$t("Select a Customer")),1),(l(!0),r(q,null,E(_(H),n=>(l(),r("option",{key:n.id,value:n.id},e(n.name),9,Vt))),128))],512),[[L,a.customer_id]]),i.value.customer_id?(l(),r("div",Ft,e(i.value.customer_id),1)):k("",!0)])]),t("div",Pt,[t("div",qt,[t("label",Et,e(o.$t("Quotation For:")),1),b(t("select",{id:"quotation_for",class:"form-select","onUpdate:modelValue":s[1]||(s[1]=n=>a.quotation_for=n),required:""},[t("option",It,e(o.$t("Select Company")),1),(l(),r(q,null,E(j,n=>t("option",{key:n.id,value:n.id},e(n.name),9,Bt)),64))],512),[[L,a.quotation_for]]),i.value.quotation_for?(l(),r("div",Mt,e(i.value.quotation_for),1)):k("",!0)])]),t("div",jt,[t("div",zt,[t("label",Qt,e(o.$t("Signature By:")),1),b(t("select",{id:"signature_by",class:"form-select","onUpdate:modelValue":s[2]||(s[2]=n=>a.signature_by=n),required:""},[t("option",Ot,e(o.$t("Select Employee")),1),(l(),r(q,null,E(z,n=>t("option",{key:n.id,value:n.name},e(n.name),9,Lt)),64))],512),[[L,a.signature_by]]),i.value.signature_by?(l(),r("div",Rt,e(i.value.signature_by),1)):k("",!0)])]),t("div",Gt,[t("div",Ht,[t("label",Yt,e(o.$t("Quotation Number")),1),b(t("input",{type:"text",id:"invoice_number",class:"form-control","onUpdate:modelValue":s[3]||(s[3]=n=>a.invoice_number=n),onInput:s[4]||(s[4]=n=>h.value=!1),required:""},null,544),[[P,a.invoice_number]]),t("small",Wt,e(h.value?o.$t("Auto-generated"):o.$t("Manual override")),1),i.value.invoice_number?(l(),r("div",Xt,e(i.value.invoice_number),1)):k("",!0)])]),t("div",Zt,[t("div",Kt,[t("label",Jt,e(o.$t("Issue Date:")),1),b(t("input",{type:"date",id:"issue_date",class:"form-control","onUpdate:modelValue":s[5]||(s[5]=n=>a.issue_date=n),required:""},null,512),[[P,a.issue_date]]),i.value.issue_date?(l(),r("div",te,e(i.value.issue_date),1)):k("",!0)])]),t("div",ee,[t("div",oe,[t("label",se,e(o.$t("Notes:")),1),b(t("textarea",{id:"notes",class:"form-control",rows:"2","onUpdate:modelValue":s[6]||(s[6]=n=>a.notes=n)},null,512),[[P,a.notes]])])])]),s[12]||(s[12]=t("hr",null,null,-1)),t("h5",ne,e(o.$t("Items")),1),i.value.items?(l(),r("div",ae,e(i.value.items),1)):k("",!0),t("div",ie,[t("table",le,[t("thead",null,[t("tr",null,[t("th",re,e(o.$t("Product")),1),t("th",null,e(o.$t("Item Name")),1),t("th",null,e(o.$t("Description")),1),t("th",de,e(o.$t("Qty")),1),t("th",ce,e(o.$t("Unit")),1),t("th",ue,e(o.$t("Unit Price")),1),t("th",me,e(o.$t("Total")),1),s[10]||(s[10]=t("th",{style:{width:"50px"}},null,-1))])]),t("tbody",null,[(l(!0),r(q,null,E(a.items,(n,g)=>(l(),r("tr",{key:g},[t("td",null,[b(t("select",{class:"form-control","onUpdate:modelValue":m=>n.product_id=m,onChange:m=>c(n)},[t("option",_e,e(o.$t("Custom item")),1),(l(!0),r(q,null,E(_(Y),m=>(l(),r("option",{key:m.id,value:m.id},e(m.code)+" - "+e(m.name),9,ve))),128))],40,pe),[[L,n.product_id]])]),t("td",null,[b(t("input",{type:"text",class:"form-select","onUpdate:modelValue":m=>n.item_name=m,required:""},null,8,he),[[P,n.item_name]]),i.value[`items.${g}.item_name`]?(l(),r("div",fe,e(i.value[`items.${g}.item_name`]),1)):k("",!0)]),t("td",null,[b(t("input",{type:"text",class:"form-control","onUpdate:modelValue":m=>n.description=m},null,8,ge),[[P,n.description]])]),t("td",null,[b(t("input",{type:"number",min:"0.01",step:"0.01",class:"form-control","onUpdate:modelValue":m=>n.qty=m,required:""},null,8,be),[[P,n.qty,void 0,{number:!0}]]),i.value[`items.${g}.qty`]?(l(),r("div",ye,e(i.value[`items.${g}.qty`]),1)):k("",!0)]),t("td",null,[b(t("select",{class:"form-select","onUpdate:modelValue":m=>n.unit_id=m},[t("option",we,e(o.$t("Select Unit")),1),(l(!0),r(q,null,E(W.value,m=>(l(),r("option",{key:m.id,value:m.id},e(m.short_name),9,xe))),128))],8,$e),[[L,n.unit_id]])]),t("td",null,[b(t("input",{type:"number",min:"0",step:"0.01",class:"form-control","onUpdate:modelValue":m=>n.unit_price=m,required:""},null,8,ke),[[P,n.unit_price,void 0,{number:!0}]]),i.value[`items.${g}.unit_price`]?(l(),r("div",Ce,e(i.value[`items.${g}.unit_price`]),1)):k("",!0)]),t("td",Se,e(V(n).toFixed(2)),1),t("td",Ae,[t("button",{type:"button",class:"btn btn-sm btn-outline-danger",disabled:a.items.length===1,onClick:m=>T(g)},[...s[11]||(s[11]=[t("i",{class:"fa-solid fa-trash"},null,-1)])],8,Ne)])]))),128))])])]),C(f,{type:"button",class:"text-none mb-4",color:"grey-lighten-3",rounded:"0",variant:"flat",onClick:N},{default:D(()=>[M(e(o.$t("+ Add Item")),1)]),_:1}),s[13]||(s[13]=t("hr",null,null,-1)),t("div",Te,[t("div",De,[t("div",Ue,[t("div",Ve,[t("div",Fe,[t("label",Pe,e(o.$t("Discount:")),1),b(t("input",{type:"number",min:"0",step:"0.01",id:"discount_amount",class:"form-control","onUpdate:modelValue":s[7]||(s[7]=n=>a.discount_amount=n)},null,512),[[P,a.discount_amount,void 0,{number:!0}]]),i.value.discount_amount?(l(),r("div",qe,e(i.value.discount_amount),1)):k("",!0)])]),t("div",Ee,[t("div",Ie,[t("label",Be,e(o.$t("VAT:")),1),b(t("input",{type:"number",min:"0",step:"0.01",id:"vat_amount",class:"form-control","onUpdate:modelValue":s[8]||(s[8]=n=>a.vat_amount=n)},null,512),[[P,a.vat_amount,void 0,{number:!0}]]),i.value.vat_amount?(l(),r("div",Me,e(i.value.vat_amount),1)):k("",!0)])]),t("div",je,[t("div",ze,[t("label",Qe,e(o.$t("Attachment:")),1),t("input",{type:"file",id:"file",class:"form-control",accept:".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx",onChange:p},null,32),i.value.file?(l(),r("div",Oe,e(i.value.file),1)):k("",!0)])])])]),t("div",Le,[t("table",Re,[t("tbody",null,[t("tr",null,[t("td",null,e(o.$t("Total Amount")),1),t("td",Ge,e(F.value.totalAmount.toFixed(2)),1)]),t("tr",null,[t("td",null,e(o.$t("Discount")),1),t("td",He,e(F.value.discountAmount.toFixed(2)),1)]),t("tr",null,[t("td",null,e(o.$t("Subtotal")),1),t("td",Ye,e(F.value.subtotalAfterDiscount.toFixed(2)),1)]),t("tr",null,[t("td",null,e(o.$t("VAT")),1),t("td",We,e(F.value.vatAmount.toFixed(2)),1)]),t("tr",Xe,[t("td",null,e(o.$t("Net Total")),1),t("td",Ze,e(F.value.netTotal.toFixed(2)),1)])])])])]),t("div",Ke,[t("div",Je,[C(f,{type:"submit",class:"text-none text-white",color:"blue-darken-4",rounded:"0",variant:"flat",disabled:B.value,loading:B.value},{default:D(()=>[M(e(o.$t("Submit")),1)]),_:1},8,["disabled","loading"]),C(f,{type:"button",class:"text-none",color:"grey-lighten-2",rounded:"0",variant:"flat",onClick:s[9]||(s[9]=n=>o.$emit("cancel"))},{default:D(()=>[M(e(o.$t("Cancel")),1)]),_:1})])])],32)]),_:1})])])}}},oo={class:"main-content-wrapper mt-4"},so={class:"container-fluid"},no={class:"d-flex justify-content-between align-items-center mt-3 mb-3"},ao={class:"page-title mb-0"},io={class:"d-flex align-center gap-2"},lo={class:"row"},ro={class:"col-md-12 mb-2"},co={class:"row align-items-center"},uo={class:"col-md-3"},mo={value:""},po=["value"],_o={class:"col-md-5"},vo={class:"search-wrapper d-flex align-center gap-2"},ho={class:"text-left"},fo={class:"text-left"},go={class:"text-left"},bo={class:"text-left"},yo={class:"text-left"},$o={class:"text-right"},wo={class:"text-center"},xo={class:"text-left"},ko={class:"text-center"},Co={key:0},So={colspan:"10",class:"text-center py-4"},Ao={key:1},No={colspan:"10",class:"text-center py-4"},To={class:"text-right"},Do={class:"text-center"},Uo=["href","title"],Vo={key:1},Fo={class:"text-center"},Po={class:"table-action-menu"},qo={class:"menu-item"},Eo=["onClick"],Io={class:"menu-item"},Bo=["onClick"],Ro={__name:"Index",setup(d){const y=[{key:"list",label:"Search",title:"All Quotation",icon:"fa-search",color:"blue-darken-3"},{key:"add",label:"New",title:"Add New Quotation",icon:"fa-plus",color:"green-darken-3"}],v=R("list"),h=mt(()=>y.find(c=>c.key===v.value)??y[0]),A=c=>{v.value=c,c==="list"&&i()},j=()=>{A("list")},{items:z,loading:$,filters:a,pagination:w,fetchData:i,changePage:B,changePerPage:H,resetFilters:K}=gt("/api/quotations",{search:"",customer_id:""}),{items:Y,fetchData:J}=it("/api/customers",{per_page:100}),W=async c=>{var p,N;try{const{data:T}=await Z.get(`/api/quotations/${c.id}`);if(!T.success)return;kt(T.data)}catch(T){nt.error(((N=(p=T.response)==null?void 0:p.data)==null?void 0:N.message)||U("Failed to load the quotation."))}},tt=async c=>{var N,T;if((await ft.fire({title:U("Are you sure?"),text:U('Delete quotation "{invoice}"?',{invoice:c.invoice_number}),icon:"warning",showCancelButton:!0,confirmButtonText:U("Yes, delete"),cancelButtonText:U("Cancel")})).isConfirmed)try{const V=await Z.delete(`/api/quotations/${c.id}`);V.data.success&&(nt.success(V.data.message),i())}catch(V){nt.error(((T=(N=V.response)==null?void 0:N.data)==null?void 0:T.message)||U("Failed to delete quotation."))}};return ct(()=>{i(),J()}),(c,p)=>{const N=I("v-btn"),T=I("v-text-field"),V=I("v-progress-linear"),F=I("v-menu"),et=I("v-table"),ot=I("v-card");return l(),r("div",oo,[t("div",so,[t("div",no,[t("h4",ao,e(c.$t(h.value.title)),1),t("div",io,[(l(),r(q,null,E(y,u=>C(N,{key:u.key,class:rt(["text-none",{"text-white":v.value===u.key}]),color:u.color,variant:v.value===u.key?"flat":"outlined",rounded:"0",onClick:o=>A(u.key)},{default:D(()=>[t("i",{class:rt(["fa-solid me-1",u.icon])},null,2),M(" "+e(c.$t(u.label)),1)]),_:2},1032,["class","color","variant","onClick"])),64))])]),v.value==="list"?(l(),lt(ot,{key:0,style:{padding:"5px","margin-top":"15px"}},{default:D(()=>[t("div",lo,[t("div",ro,[t("div",co,[p[3]||(p[3]=t("div",{class:"col-md-4"},null,-1)),t("div",uo,[b(t("select",{class:"form-select","onUpdate:modelValue":p[0]||(p[0]=u=>_(a).customer_id=u)},[t("option",mo,e(c.$t("All Customers")),1),(l(!0),r(q,null,E(_(Y),u=>(l(),r("option",{key:u.id,value:u.id},e(u.name),9,po))),128))],512),[[L,_(a).customer_id]])]),t("div",_o,[t("div",vo,[C(T,{variant:"outlined",density:"compact",placeholder:c.$t("Search invoice no..."),modelValue:_(a).search,"onUpdate:modelValue":p[1]||(p[1]=u=>_(a).search=u),"hide-details":"",class:"flex-grow-1"},null,8,["placeholder","modelValue"]),C(N,{type:"button",onClick:_(i),class:"text-none text-white",color:"blue-darken-3",rounded:"0",variant:"flat","min-width":"100"},{default:D(()=>[M(e(c.$t("Search")),1)]),_:1},8,["onClick"]),C(N,{onClick:ut(_(K),["prevent"]),class:"text-none",color:"grey-lighten-3",rounded:"0",variant:"flat","min-width":"100"},{default:D(()=>[M(e(c.$t("Reload")),1)]),_:1},8,["onClick"])])])])]),C(et,{class:"custom-bordered"},{default:D(()=>[t("thead",null,[t("tr",null,[p[4]||(p[4]=t("th",{class:"text-left"},"#",-1)),t("th",ho,e(c.$t("Quotation No")),1),t("th",fo,e(c.$t("Customer")),1),t("th",go,e(c.$t("Issue Date")),1),t("th",bo,e(c.$t("Signature By")),1),t("th",yo,e(c.$t("Quotation For")),1),t("th",$o,e(c.$t("Net Total")),1),t("th",wo,e(c.$t("File")),1),t("th",xo,e(c.$t("Created By")),1),t("th",ko,e(c.$t("Action")),1)])]),t("tbody",null,[_($)?(l(),r("tr",Co,[t("td",So,[C(V,{indeterminate:"",color:"primary",size:"30"}),M(" "+e(c.$t("Loading...")),1)])])):_(z).length?(l(!0),r(q,{key:2},E(_(z),(u,o)=>(l(),r("tr",{key:u.id},[t("td",null,e((_(w).page-1)*_(w).perPage+o+1),1),t("td",null,e(u.invoice_number),1),t("td",null,e(u.customer_name),1),t("td",null,e(u.issue_date),1),t("td",null,e(u.signature_by),1),t("td",null,e(u.concern_company_name??"-"),1),t("td",To,e(Number(u.net_total).toFixed(2)),1),t("td",Do,[u.file_url?(l(),r("a",{key:0,href:u.file_url,target:"_blank",rel:"noopener",title:c.$t("Open attachment")},[...p[5]||(p[5]=[t("i",{class:"fa-solid fa-paperclip"},null,-1)])],8,Uo)):(l(),r("span",Vo,"-"))]),t("td",null,[C(ht,{name:u.created_by_name,at:u.created_at},null,8,["name","at"])]),t("td",Fo,[C(F,null,{activator:D(({props:s})=>[t("button",vt({type:"button",class:"table-action-button"},{ref_for:!0},s),[...p[6]||(p[6]=[t("i",{class:"fa-solid fa-bars"},null,-1)])],16)]),default:D(()=>[t("ul",Po,[t("li",qo,[t("button",{type:"button",class:"menu-link",onClick:s=>W(u)},e(c.$t("Print Quotation")),9,Eo)]),t("li",Io,[t("button",{type:"button",class:"menu-link",onClick:s=>tt(u)},e(c.$t("Delete")),9,Bo)])])]),_:2},1024)])]))),128)):(l(),r("tr",Ao,[t("td",No,e(c.$t("No records found.")),1)]))])]),_:1}),C(bt,{"current-page":_(w).page,"per-page":_(w).perPage,total:_(w).total,"last-page":_(w).lastPage,onPageChange:_(B),onPerPageChange:_(H)},null,8,["current-page","per-page","total","last-page","onPageChange","onPerPageChange"])])]),_:1})):v.value==="add"?(l(),lt(eo,{key:1,onSaved:j,onCancel:p[2]||(p[2]=u=>A("list"))})):k("",!0)])])}}};export{Ro as default};
