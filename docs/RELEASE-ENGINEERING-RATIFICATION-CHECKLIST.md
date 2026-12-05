# Release Engineering Ratification Checklist

**Status:** `MAINTAINER_RATIFIED_EXTERNAL_VERIFICATION_WAIVED`

**Release Engineering owner:** SPP maintainer

**Approval authority:** SPP maintainer

**Maintainer approval date:** 2026-12-05

**Source procedure:** `docs/RELEASE-ENGINEERING-KEYS-AND-RUNTIME-UPDATES.md`
is ratified as policy by the maintainer. Product-specific operational values
are maintained in relevant restricted operational systems and are not
reproduced here. No private keys, production key IDs, HSM identifiers, named
operators, contacts, URLs, dates, support deadlines, or fingerprints are
supplied or inferred here.

## Ratification record

- **Policy:** Approved by the SPP maintainer on 2026-12-05.
- **Operational implementation evidence:** Unavailable in this repository
  and not required for this policy approval. This record does not claim HSM
  provisioning, backup restoration, release exercises, or customer update
  procedures were executed.
- **External verification:** Waived; external Release Engineering
  ratification, operational exercises, and third-party confirmation are not
  mandatory gates for this approval.
- **Risk acceptance:** The maintainer accepts the risk of proceeding without
  external operational verification.
- **ADR state:** ADR-003 and ADR-004 are accepted. This ratification does not
  authorize Phase 3 or Runtime/Trust Ring integration.

The table below tracks operational evidence and implementation detail, not
whether the policy has been ratified. Its historical row states are not
requests for another maintainer approval. External verification is waived.
Imperative wording in the execution column describes operational procedures,
not outstanding policy approval requests.

Operational evidence labels in the table do not alter the maintainer's
ratification record above:

- `READY_FOR_RATIFICATION` — the policy language was ready for review; that
  review has now been completed by the maintainer.
- `NEEDS_MAINTAINER_INPUT` — a historical checklist label for operational
  details; it is not a request for another policy approval. Product-specific
  values are maintained in restricted operational systems.
- `INCOMPLETE` — an execution record is unavailable here or the exercise has
  not been evidenced; it is not required for this policy approval.
- `APPROVED` — policy ratification is recorded above. This does not certify
  operational execution or external verification.

| Requirement | Ratified policy | Evidence available in repository | Operational record/evidence (restricted system; not reproduced) | Execution note (not a ratification request) | Evidence label |
|---|---|---|---|---|---|
| Production package-signing key generation | Generate Ed25519 keys inside managed signing infrastructure; never on workstations or CI | Ratified runbook § Package-signing key generation and custody | Approved service, production key reference, ceremony record | Retain operational procedure and evidence in restricted system | NEEDS_MAINTAINER_INPUT |
| Non-production package-signing keys | Separate keys and access scopes from production | Ratified runbook § Package-signing key generation and custody | Non-production service/partition and key lifecycle | Retain operational procedure and evidence in restricted system | NEEDS_MAINTAINER_INPUT |
| Runtime-release signing keys | Keep separate from package keys and use a signed release manifest | Ratified runbook § Runtime release authentication | Service/partition, key reference, operators, ceremony evidence | Retain operational procedure and evidence in restricted system | NEEDS_MAINTAINER_INPUT |
| Offline recovery keys | Keep offline, separate, and use only for emergency authorization | Ratified runbook § Runtime release authentication and § Emergency compromise procedure | Custodians, secure location, access and recovery contacts | Retain operational procedure and evidence in restricted system | NEEDS_MAINTAINER_INPUT |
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

## Decision boundary

The maintainer's explicit approval in this record ratifies the policy only.
Product-specific operational values remain in restricted operational
systems. Missing or unexecuted operational evidence is not represented as
passed, and no external verification is claimed.
