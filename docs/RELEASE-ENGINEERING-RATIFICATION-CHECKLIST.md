# Release Engineering Ratification Checklist

**Accountable owner:** The maintainer has confirmed personal responsibility
for Release Engineering ratification. This does not constitute ratification.

**Source procedure:** `docs/RELEASE-ENGINEERING-KEYS-AND-RUNTIME-UPDATES.md`
is a draft. It contains generic procedures but lacks product-specific values
and completed operational exercise evidence. No private keys, production key
IDs, HSM identifiers, named operators, contacts, URLs, dates, support
deadlines, or fingerprints are supplied or inferred here.

Status values:

- `READY_FOR_RATIFICATION` — the generic procedure is documented and ready
  for explicit maintainer review.
- `NEEDS_MAINTAINER_INPUT` — a product-specific value or decision is missing.
- `INCOMPLETE` — required execution evidence or an operational procedure is
  missing.
- `APPROVED` — only after the maintainer explicitly approves the actual
  procedure and values. No item is currently approved.

| Requirement | Current documented procedure | Evidence available | Missing value or decision | Maintainer decision | State |
|---|---|---|---|---|---|
| Production package-signing key generation | Generate Ed25519 keys inside managed signing infrastructure; never on workstations or CI | Draft runbook § Package-signing key generation and custody | Approved service, production key reference, ceremony record | Select and ratify exact generation procedure | NEEDS_MAINTAINER_INPUT |
| Non-production package-signing keys | Separate keys and access scopes from production | Draft runbook § Package-signing key generation and custody | Non-production service/partition and key lifecycle | Ratify separation and allowed use | NEEDS_MAINTAINER_INPUT |
| Runtime-release signing keys | Keep separate from package keys and use a signed release manifest | Draft runbook § Runtime release authentication | Service/partition, key reference, operators, ceremony evidence | Ratify exact role separation and procedure | NEEDS_MAINTAINER_INPUT |
| Offline recovery keys | Keep offline, separate, and use only for emergency authorization | Draft runbook § Runtime release authentication and § Emergency compromise procedure | Custodians, secure location, access and recovery contacts | Ratify custody and authorization | NEEDS_MAINTAINER_INPUT |
| HSM or equivalent managed infrastructure | Managed service/HSM required for production keys | Generic control described; no product system selected | Provider, service ID, boundary, configuration, assurance evidence | Select and ratify infrastructure | NEEDS_MAINTAINER_INPUT |
| Operator authentication and role assignment | Least privilege and strong authentication | Generic requirements documented | Authorized role assignments and authentication policy | Supply controlled-record references and ratify | NEEDS_MAINTAINER_INPUT |
| Two-person approval | Production signing and sensitive key operations require two-person approval | Generic procedure documented | Actual approver roles and tested approval workflow | Ratify roles and workflow | NEEDS_MAINTAINER_INPUT |
| Audit logging | Record key ID, digest, requester, approver, result, and time; never private material | Generic fields documented | Logging service, retention, access control, test evidence | Ratify logging configuration | NEEDS_MAINTAINER_INPUT |
| Encrypted key backup | HSM-native encrypted backup under offline custody | Generic prohibition/control documented | Backup facility, encryption/key custody, custodians | Ratify backup procedure | NEEDS_MAINTAINER_INPUT |
| Backup restoration | Two-of-three custodian approval; annual controlled restore exercise | Procedure described | No completed restore evidence, schedule, test facility | Provide exercise record and ratify cadence | INCOMPLETE |
| Key compromise response | Suspend signing, preserve logs, rotate key, publish authenticated emergency Runtime | Generic steps documented | Incident contacts, response authority, exercised evidence | Supply contacts in controlled system and ratify | NEEDS_MAINTAINER_INPUT |
| Initial Runtime authenticity | Authenticate installer and pin release key; independently publish fingerprint | Generic verification procedure documented | Initial installer channel, independent fingerprint channel, verifier | Select channels and ratify customer flow | NEEDS_MAINTAINER_INPUT |
| Authenticated online distribution | Signed manifest, bundle/ring digests, atomic activation | Generic procedure documented | Production URL/channel, deployment permissions, verification evidence | Supply channel and ratify | NEEDS_MAINTAINER_INPUT |
| Authenticated offline distribution | Byte-identical signed release artifacts and independent verifier | Generic procedure documented | Offline media/channel and authenticated verifier distribution | Supply channel and ratify | NEEDS_MAINTAINER_INPUT |
| Release-key transitions and trust-ring updates | Transition signed by currently trusted release key; preserve recovery key | Generic policy documented | Release IDs, actual public fingerprints, integration/test evidence | Ratify transition process after evidence review | NEEDS_MAINTAINER_INPUT |
| R1/R2 rollout | R1 adds new key verify-only; R2 activates it after cohort gate | Generic sequence documented | Release identifiers, target dates, test evidence | Choose and ratify release gates | NEEDS_MAINTAINER_INPUT |
| Customer support cohort and cutover communications | Assess supported Runtime cohort before R2 and communicate requirements | Generic requirement documented | Cohort definition, deadlines, exception policy, channels | Supply values and ratify communications | NEEDS_MAINTAINER_INPUT |
| Old-key retirement | Remove only after support window and overlap end | Generic policy documented | Support dates, removal release, exception handling | Set and ratify retirement criteria | NEEDS_MAINTAINER_INPUT |
| Emergency update distribution | Authenticated emergency Runtime via online/offline channels | Generic procedure documented | Emergency channels, release contacts, exercise evidence | Ratify and provide controlled values | NEEDS_MAINTAINER_INPUT |
| Recovery-key use | Use pre-pinned key only if routine release key is untrusted | Generic procedure documented | Operator authorization, recovery instructions, exercise evidence | Ratify and provide evidence | NEEDS_MAINTAINER_INPUT |
| Runtime rollback limitations | Rollback restores old trust decisions; no anti-rollback guarantee | Explicitly documented | Customer-facing wording and supported rollback procedure | Review and ratify disclosure | READY_FOR_RATIFICATION |
| Published public fingerprints | Publish through an independent authenticated channel | Requirement documented; no fingerprint value supplied | Actual fingerprints and publication locations | Supply/verify values; never place private key material here | NEEDS_MAINTAINER_INPUT |
| Customer verification instructions | Verify the actual web/installer SAPI and authenticate the verifier/fingerprint | Requirements documented, but no final customer procedure tested | Approved utility, exact steps, hosting-provider guidance, validation evidence | Complete, test, and ratify instructions | INCOMPLETE |

## Maintainer sign-off

No approval is recorded. The maintainer must review the completed procedures,
product-specific values, and execution evidence before changing any row to
`APPROVED`.

- [ ] I approve the documented Release Engineering procedures and the
  product-specific values recorded in the controlled release record.
- Maintainer:
- Date:
- Evidence/reference:

Until explicit sign-off is recorded, the runbook remains unratified and
ADR-004 remains Proposed.
