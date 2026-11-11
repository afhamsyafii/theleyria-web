const fs = require('fs'), path = require('path');
// Explicit exact replacements, not ignored attributes or a regenerated baseline.
module.exports = function applyHomepageContract(original) {
    const contract = JSON.parse(fs.readFileSync(path.join(__dirname,'../Fixtures/homepage-performance-changes.json')));
    const expected = structuredClone(original);
    for (const change of contract.changes) {
        const node = expected[change.node];
        if (node.tag !== change.tag) throw Error('Unexpected original node for '+change.slot);
        const attributes = Object.fromEntries(node.attributes);
        for (const [key, value] of Object.entries(change.before)) {
            if ((attributes[key] ?? null) !== value) throw Error('Original attribute mismatch for '+change.slot+': '+key);
        }
        Object.assign(attributes,change.after);
        node.attributes = Object.entries(attributes).sort(([a],[b])=>a.localeCompare(b,'en'));
        // Original browser capture uses JavaScript's default code-unit sorting.
        node.attributes.sort();
    }
    const navigation=JSON.parse(fs.readFileSync(path.join(__dirname,'../Fixtures/homepage-navigation-changes.json')));
    for(const change of navigation.changes){
        const node=expected[change.node],attributes=Object.fromEntries(node.attributes);
        if(node.tag!=='A')throw Error('Unexpected navigation node '+change.slot);
        for(const [key,value] of Object.entries(change.before))if((attributes[key]??null)!==value)throw Error('Original navigation attribute mismatch: '+change.slot+'/'+key);
        for(const [key,value] of Object.entries(change.after)){if(value===null)delete attributes[key];else attributes[key]=value;}
        node.attributes=Object.entries(attributes).sort();
    }
    const cms=JSON.parse(fs.readFileSync(path.join(__dirname,'../Fixtures/homepage-cms-changes.json')));
    for(const change of cms.textChanges){
        if(JSON.stringify(expected[change.node].text)!==JSON.stringify(change.before))throw Error('Unexpected CMS text source');
        expected[change.node].text=change.after;
    }
    for(const group of [...cms.removedGroups].reverse())expected.splice(group.start,group.endExclusive-group.start);
    return expected;
};

module.exports.normalizeRuntime = function normalizeRuntime(original) {
    const dom = structuredClone(original);
    for (const node of dom) for (const attribute of node.attributes) {
        if (['href','src'].includes(attribute[0])) attribute[1]=attribute[1].replace(/^https?:\/\/(?:localhost|127\.0\.0\.1)(?::\d+)?(?=\/|$)/,'__LOCAL_ORIGIN__');
        // Alpine can reinsert the same header classes in a different order. Keep every token.
        if (attribute[0]==='class') attribute[1]=attribute[1].trim().split(/\s+/).sort().join(' ');
    }
    return dom;
};
