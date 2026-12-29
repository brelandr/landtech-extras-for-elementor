## Summary

-

## Public write checklist

- [ ] Rate-limit key comes from the visitor IP or a server-side id, not a request field
- [ ] Unauthenticated writes have a cardinality cap
- [ ] Authorization is a capability, signed token, or first-party nonce plus Origin
- [ ] Empty or failed remote lookups are cached or skipped
- [ ] URL controls do not emit javascript: or other executable schemes
