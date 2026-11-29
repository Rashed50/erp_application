import{U as Y,V as Z,v as n,T as G}from"./index.1795947016617.C1slTIxP.js";import{f as J}from"./formatDateTime-DskkF7bh.js";function et(){const S=Y(),t=e=>String(e??"").replace(/[&<>"']/g,o=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"})[o]),u=e=>(Number(e)||0).toFixed(2),C=(e,o)=>e||o?`${n("Created By")}: ${e||"-"} | ${n("Created At")}: ${J(o)}`:"",A=e=>Array.isArray(e)?e.length?e.map(o=>typeof o=="object"?o.name??o.title??"":o).join(", "):"":typeof e=="object"&&e!==null?e.name??e.title??"":e??"",F={portrait:{width:210,height:297},landscape:{width:297,height:210}},L=8,P=({title:e="",contentHtml:o="",orientation:a="portrait",signatures:m=[],logo:c=(y=>(y=S.company)==null?void 0:y.logo_url)()||"",extraCss:i="",logoLeft:l=!1,footerNoteHtml:r="",entryNote:g=""})=>{const b=F[a]??F.portrait,d=12,f=Math.round(b.width/25.4*96),p=window.open("","_blank");if(!p)return;const v=new URL(Z,window.location.origin).href,h=S.company??{},w=[h.phone?`${t(n("Phone:"))} ${t(h.phone)}`:"",h.email?`${t(n("Email:"))} ${t(h.email)}`:""].filter(Boolean).join(" &nbsp;|&nbsp; "),j=new Date().toLocaleString(G(),{dateStyle:"medium",timeStyle:"short"}),_=`
            <div class="side-box print-date" ${l?'style="text-align:right"':""}>
                <strong>${t(n("Print Date:"))}</strong><br>${t(j)}
            </div>
        `,$=`
            <div class="side-box logo-box" ${l?'style="text-align:left"':""}>
                ${c?`<img src="${t(c)}" onerror="this.onerror=null;this.src='${v}'" />`:""}
            </div>
        `,k=`
            <div class="header">
                ${l?$:_}
                <div class="title-box">
                    ${h.company_name?`<h5>${t(h.company_name)}</h5>`:""}
                    ${h.address?`<p>${t(h.address)}</p>`:""}
                    ${w?`<p>${w}</p>`:""}
                </div>
                ${l?_:$}
            </div>
        `,N=h.company_name||"",H=Math.max(28,Math.min(110,Math.round(f*1.1/((N.length||1)*.6)))),z=N?`<div class="watermark"><span>${t(N)}</span></div>`:"",s=`
            <div class="print-footer">
                ${m.length?`
                <div class="signatures">
                    ${m.map(M=>`
                        <div class="sign">
                            <div class="line"></div>
                            <p>${t(n(M))}</p>
                        </div>
                    `).join("")}
                </div>
            `:""}
                ${g?`<p class="system-note">${t(g)}</p>`:""}
                ${r||`<p class="system-note">${t(n("This report is computer system generated, and authentic without signature"))}</p>`}
            </div>
        `,T=`
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=${f}">
            <title>${t(e)}</title>
            <style>
                @page {
                    size: A4 ${a};
                    margin: ${d}mm;
                }

                * {
                    box-sizing: border-box;
                }

                html {
                    -webkit-text-size-adjust: 100%;
                    text-size-adjust: 100%;
                }

                body {
                    font-family: Arial, Helvetica, sans-serif;
                    font-size: 12px;
                    color: #000;
                    margin: 0;
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }

                /* On screen the preview is an A4 sheet; in print the @page box is the sheet. */
                .page-content {
                    width: ${b.width}mm;
                    min-height: ${b.height}mm;
                    margin: 0 auto;
                    padding: ${d}mm;
                    display: flex;
                    flex-direction: column;
                }

                @media screen {
                    body {
                        background: #e9e9e9;
                    }

                    .page-content {
                        background: #fff;
                        box-shadow: 0 0 6px rgba(0, 0, 0, 0.25);
                    }
                }

                @media print {
                    .page-content {
                        width: auto;
                        min-height: ${b.height-d*2}mm;
                        padding: 0;
                    }
                }

                /* A fixed element repeats on every printed page. It sits above the
                   content (faint and click-through) so shaded cells don't hide it. */
                .watermark {
                    position: fixed;
                    inset: 0;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    pointer-events: none;
                    z-index: 10;
                    overflow: hidden;
                }

                .watermark span {
                    font-size: ${H}px;
                    font-weight: bold;
                    color: #000;
                    opacity: 0.07;
                    white-space: nowrap;
                    text-transform: uppercase;
                    transform: rotate(-30deg);
                }

                .header {
                    display: flex;
                    align-items: center;
                    border-bottom: 2px solid #000;
                    padding-bottom: 10px;
                    margin-bottom: 10px;
                }

                .side-box {
                    width: 130px;
                }

                .print-date {
                    font-size: 11px;
                    text-align: left;
                }

                .logo-box {
                    text-align: right;
                }

                .logo-box img {
                    max-width: 90px;
                    max-height: 70px;
                }

                .title-box {
                    flex: 1;
                    text-align: center;
                }

                .title-box h5 {
                    font-size: 18px;
                    margin: 0 0 6px;
                }

                .title-box p {
                    margin: 2px 0;
                }

                .doc-title {
                    text-align: center;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 10px;
                }

                /* Long text wraps inside its cell so the table never runs past the A4 width. */
                th, td {
                    border: 1px solid #000;
                    padding: 5px;
                    overflow-wrap: anywhere;
                }

                th {
                    background: #f2f2f2;
                    font-weight: bold;
                }

                thead {
                    display: table-header-group;
                }

                tr {
                    page-break-inside: avoid;
                }

                /* ---------- INVOICE ---------- */
                .invoice-info {
                    display: flex;
                    justify-content: space-between;
                    gap: 20px;
                }

                .invoice-info p {
                    margin: 3px 0;
                }

                .invoice-info .meta {
                    text-align: right;
                }

                table.totals {
                    width: 45%;
                    margin-left: auto;
                }

                table.totals th {
                    text-align: left;
                }

                table.totals td {
                    text-align: right;
                }

                .notes {
                    margin-top: 12px;
                }

                /* ---------- FOOTER ---------- */
                .print-footer {
                    margin-top: auto;
                    padding-top: 30px;
                    text-align: center;
                    font-size: 12px;
                    page-break-inside: avoid;
                }

                .print-footer .signatures {
                    display: flex;
                    justify-content: space-around;
                    padding-top: 20px;
                    margin-bottom: 15px;
                }

                .print-footer .system-note {
                    border-top: 1px solid #000;
                    padding-top: 6px;
                    margin: 0;
                    font-size: 11px;
                    font-style: italic;
                }

                .print-footer .line {
                    width: 120px;
                    border-top: 1px solid #000;
                    margin: 0 auto 5px;
                }

                ${i}
            </style>
        </head>

        <body>

        ${z}

        <div class="page-content">
        ${k}
        ${e?`<h3 class="doc-title">${t(e)}</h3>`:""}

        ${o}

        ${s}
        </div>

            <script>
                window.onload = function () {
                    window.focus();

                    setTimeout(function () {
                        window.print();
                    }, 300);

                    window.onafterprint = function () {
                        if (window.opener) {
                            window.opener.focus();
                        }

                        setTimeout(function () {
                            window.close();
                        }, 300);
                    };
                };
            <\/script>

        </body>
        </html>
        `;p.document.open(),p.document.write(T),p.document.close()},R=({title:e="",columns:o=[],items:a=[],totalRow:m=null,signatures:c=[],logo:i=(r=>(r=S.company)==null?void 0:r.logo_url)()||"",orientation:l=o.length>=L?"landscape":"portrait"})=>{if(!Array.isArray(a)||!a.length||!o.length)return;const g=`
            <thead>
                <tr>
                    ${o.map(d=>`<th style="text-align:${d.align||"left"}">${d.label}</th>`).join("")}
                </tr>
            </thead>
        `,y=`
            <tbody>
                ${a.map((d,f)=>`
                    <tr${d.__emphasis?' style="font-weight:bold"':""}>
                        ${o.map(p=>`
                            <td style="text-align:${p.align||"left"}">
                                ${p.key==="index"?f+1:p.format?p.format(d[p.key],d):A(d[p.key])}
                            </td>
                        `).join("")}
                    </tr>
                `).join("")}
            </tbody>
        `,b=m?`
                <tfoot>
                    <tr>
                        ${o.map(d=>`<th style="text-align:${d.align||"left"}">${m[d.key]??""}</th>`).join("")}
                    </tr>
                </tfoot>
            `:"";P({title:e,logo:i,orientation:l,signatures:c,contentHtml:`<table>${g}${y}${b}</table>`})},E=["","One","Two","Three","Four","Five","Six","Seven","Eight","Nine","Ten","Eleven","Twelve","Thirteen","Fourteen","Fifteen","Sixteen","Seventeen","Eighteen","Nineteen"],B=["","","Twenty","Thirty","Forty","Fifty","Sixty","Seventy","Eighty","Ninety"],I=e=>{const o=[];return e>=100&&(o.push(`${E[Math.floor(e/100)]} Hundred`),e%=100),e>=20?o.push(B[Math.floor(e/10)]+(e%10?` ${E[e%10]}`:"")):e>0&&o.push(E[e]),o.join(" ")},U=e=>{const o=Math.round((Number(e)||0)*100)/100;let a=Math.floor(o);const m=Math.round((o-a)*100);if(a===0&&m===0)return"Zero Taka Only";const c=[];for(const[r,g]of[[1e7,"Crore"],[1e5,"Lakh"],[1e3,"Thousand"]])a>=r&&(c.push(`${I(Math.floor(a/r))} ${g}`),a%=r);a>0&&c.push(I(a));const i=c.length?`${c.join(" ")} Taka`:"",l=m?`${I(m)} Paisa`:"";return`${[i,l].filter(Boolean).join(" and ")} Only`},V=`
        .bill-title { text-align: center; font-size: 18px; letter-spacing: 3px; margin: 4px 0 10px; text-transform: uppercase; }
        .bill-info p { margin: 4px 0; }
        .bill-info .to-name { font-weight: bold; }
        table.bill-items th { text-align: center; }
        table.bill-items tbody td { border-top: 0; border-bottom: 0; }
        table.bill-items tbody tr:last-child td { border-bottom: 1px solid #000; }
        .bill-filler td { height: 22px; }
        table.bill-totals { width: 52%; margin-left: auto; margin-top: 0; }
        table.bill-totals th, table.bill-totals td { border: 0; border-bottom: 1px solid #000; background: transparent; padding: 4px 5px; }
        table.bill-totals th { text-align: left; font-weight: normal; }
        table.bill-totals td { text-align: right; }
        table.bill-totals tr.strong th, table.bill-totals tr.strong td { font-weight: bold; }
        .bill-words { margin-top: 12px; }
        .footer-box { border: 1px solid #000; padding: 6px 10px; text-align: center; }
        .footer-box p { margin: 0 0 6px; font-style: italic; }
        .footer-box .contacts { display: flex; justify-content: space-between; font-style: normal; font-size: 11px; }
    `,W=({title:e,partyName:o,partyAddress:a,billNo:m,reference:c,subject:i,items:l,totals:r,previousAdvance:g,notes:y,signatures:b,entryNote:d=""})=>{const f=S.company??{},p=Number(r.total_amount)||0,v=Number(r.discount_amount)||0,h=Number(r.vat_amount)||0,w=p-v,j=h>0&&w>0?` (${Number((h/w*100).toFixed(2))}%)`:"",_=(Number(g==null?void 0:g.amount)||0)+(Number(r.paid_amount)||0),$=Number(r.due_amount)||0,k=`
            <div class="bill-info">
                <p><strong>${t(n("Bill No:"))}</strong> ${t(m)}</p>
                <p style="margin-top:10px"><strong>${t(n("To"))}</strong></p>
                <p class="to-name">${t(o)}</p>
                ${a?`<p>${t(a)}</p>`:""}
                ${c?`<p><strong>${t(n("PO:"))}</strong> ${t(c)}</p>`:""}
                ${i?`<p><strong>${t(n("Sub:"))}</strong> ${t(i)}</p>`:""}
            </div>
        `,N=Math.max(0,6-l.length),H=`
            <table class="bill-items">
                <thead>
                    <tr>
                        <th style="width:6%">${t(n("SL"))}</th>
                        <th>${t(n("Description of Item"))}</th>
                        <th style="width:9%">${t(n("Unit"))}</th>
                        <th style="width:9%">${t(n("Qty"))}</th>
                        <th style="width:14%">${t(n("Unit Rate"))}</th>
                        <th style="width:16%">${t(n("Sub Total"))}</th>
                    </tr>
                </thead>
                <tbody>
                    ${l.map((x,O)=>`
                        <tr>
                            <td style="text-align:center">${O+1}</td>
                            <td>
                                ${t(x.item_name)}
                                ${x.description?`<br><small>${t(x.description)}</small>`:""}
                            </td>
                            <td style="text-align:center">${t(x.unit)}</td>
                            <td style="text-align:right">${t(x.qty)}</td>
                            <td style="text-align:right">${u(x.unit_price)}</td>
                            <td style="text-align:right">${u((Number(x.qty)||0)*(Number(x.unit_price)||0))}</td>
                        </tr>
                    `).join("")}
                    ${Array.from({length:N},()=>'<tr class="bill-filler"><td></td><td></td><td></td><td></td><td></td><td></td></tr>').join("")}
                </tbody>
            </table>
        `,D=`
            <table class="bill-totals">
                ${[["Total",p],...v>0?[["Discount",v]]:[],["VAT",h,"",j],["Sub Total",r.net_total,"strong"],["Advance Paid",_],["Net Payable",$,"strong"]].map(([x,O,q="",Q=""])=>`
                    <tr class="${q}"><th>${t(n(x)+Q)}</th><td>${u(O)}</td></tr>
                `).join("")}
            </table>
        `,s=`<p class="bill-words"><strong>${t(n("In word:"))}</strong> ${t(U($))}</p>`,T=y?`<p><strong>${t(n("Notes:"))}</strong> ${t(y)}</p>`:"",M=`
            <div class="footer-box">
                <p>${t(n("This is a computer generated bill."))}</p>
                <div class="contacts">
                    <span>${t(n("Email:"))} ${t(f.email)}</span>
                    <span>${t(n("Contact No:"))} ${t(f.phone)}</span>
                </div>
            </div>
        `;P({signatures:b,logoLeft:!0,extraCss:V,footerNoteHtml:M,entryNote:d,contentHtml:`<h3 class="bill-title">${t(n(e))}</h3>${k}${H}${D}${s}${T}`})};return{printTable:R,printInvoice:({title:e="Invoice",partyLabel:o="",partyName:a="",meta:m=[],items:c=[],totals:i={},previousAdvance:l=null,notes:r="",signatures:g=["Received by","Authorized Signature"],variant:y="classic",partyAddress:b="",billNo:d="",reference:f="",subject:p="",createdBy:v="",createdAt:h=""})=>{const w=C(v,h);if(y==="bill")return W({title:e,partyName:a,partyAddress:b,billNo:d,reference:f,subject:p,items:c,totals:i,previousAdvance:l,notes:r,signatures:g,entryNote:w});const j=`
            <div class="invoice-info">
                <div>
                    <p><strong>${t(n(o))}</strong> ${t(a)}</p>
                </div>
                <div class="meta">
                    ${m.filter(s=>s.value).map(s=>`<p><strong>${t(n(s.label))}</strong> ${t(s.value)}</p>`).join("")}
                </div>
            </div>
        `,_=`
            <table>
                <thead>
                    <tr>
                        <th style="text-align:left">#</th>
                        <th style="text-align:left">${t(n("Item"))}</th>
                        <th style="text-align:right">${t(n("Qty"))}</th>
                        <th style="text-align:left">${t(n("Unit"))}</th>
                        <th style="text-align:right">${t(n("Unit Price"))}</th>
                        <th style="text-align:right">${t(n("Discount"))}</th>
                        <th style="text-align:right">${t(n("VAT"))}</th>
                        <th style="text-align:right">${t(n("Total"))}</th>
                    </tr>
                </thead>
                <tbody>
                    ${c.map((s,T)=>`
                        <tr>
                            <td>${T+1}</td>
                            <td>
                                ${t(s.item_name)}
                                ${s.description?`<br><small>${t(s.description)}</small>`:""}
                            </td>
                            <td style="text-align:right">${t(s.qty)}</td>
                            <td>${t(s.unit)}</td>
                            <td style="text-align:right">${u(s.unit_price)}</td>
                            <td style="text-align:right">${u(s.discount)}</td>
                            <td style="text-align:right">${u(s.vat)}</td>
                            <td style="text-align:right">${u(s.total_amount)}</td>
                        </tr>
                    `).join("")}
                </tbody>
            </table>
        `,$=Number(l==null?void 0:l.amount)||0,k=$>0?[["Previous Advance / Bill Adjustment",$],["Payable Amount",(Number(i.net_total)||0)-$]]:[],H=`
            <table class="totals">
                ${[["Total Amount",i.total_amount],...Number(i.overall_discount)?[["Overall Discount",i.overall_discount]]:[],["Discount",i.discount_amount],...Number(i.overall_vat)?[["Overall VAT",i.overall_vat]]:[],["VAT",i.vat_amount],["Net Total",i.net_total],...k,["Paid",i.paid_amount],["Due",i.due_amount]].map(([s,T])=>`
                    <tr>
                        <th>${t(n(s))}</th>
                        <td>${u(T)}</td>
                    </tr>
                `).join("")}
            </table>
        `,z=$>0&&(l!=null&&l.purpose)?`<div class="notes"><strong>${t(n("Adjustment Purpose"))}:</strong> ${t(l.purpose)}</div>`:"",D=r?`<div class="notes"><strong>${t(n("Notes:"))}</strong> ${t(r)}</div>`:"";P({title:n(e),signatures:g,entryNote:w,contentHtml:j+_+H+z+D})},printDocument:P}}export{et as u};
