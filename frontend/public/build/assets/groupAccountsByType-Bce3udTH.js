function s(n){const o=new Map;for(const c of n){const t=c.account_type||"Other";o.has(t)||o.set(t,[]),o.get(t).push(c)}return[...o].map(([c,t])=>({type:c,accounts:t}))}export{s as g};
