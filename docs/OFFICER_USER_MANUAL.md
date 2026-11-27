# NIS-PCRMS Officer User Manual

**Audience:** Records Officers, Custody Officers, Investigating Officers, Release Officers, Unit Commanders, and Audit Officers

---

## 1. Signing In & Securing Your Account

1. Open NIS-PCRMS on desktop, tablet, or smartphone browser and enter your **Official NIS Email** or **NIS Service Number** and password.
2. If MFA is enabled for your account, enter the 6-digit code from your authenticator app (or a one-time recovery code).
3. On mobile devices, tap the top-left menu icon (`☰`) to open the navigation drawer.

## 2. Registering a Recovered / Seized Passport (Records Officer)

1. Open **Register Passport**.
2. Complete **Section A** (Passport Identification & Holder Details), **Section B** (Recovery & Seizure Circumstances), **Section C** (Foreign Agency & Nigerian Diplomatic Mission), **Section D** (NIS Receipt & Handover), and **Section E** (Encrypted Supporting Documents — PDF/JPG/PNG up to 10 MB).
3. Click **Save as Draft** if documents are pending, or **Complete Registration & Generate QR** to issue a unique tracking reference (`DFU-YYYY-NNNNNN`) and opaque QR tag.
4. Print the **Registration Acknowledgement** and **Archival QR Label** from the passport dossier.

## 3. Assigning Physical Storage & Reconciling Vaults (Custody Officer)

1. Open the passport dossier → **Physical Storage** tab.
2. Select a vacant physical location (`Room → Cabinet → Shelf → Box → Envelope/Pouch`), state the reason, and click **Assign Physical Slot**.
3. Periodically conduct room audits under **Storage Management → Inventory Reconciliation**; any count mismatch automatically alerts the Unit Commander and Audit Officer.

## 4. Scanning QR Labels & Searching Records

1. Open **QR Scanner & Lookup** on a mobile device or desktop with webcam.
2. Tap **Start**, grant camera permission, and frame the archival QR label. The system resolves the opaque token to the authenticated passport dossier.
3. If no camera is available, enter the tracking reference (e.g. `DFU-2026-000001`) in the **Manual Tracking Reference Fallback** field.
4. For advanced queries, open **Passport Search** and filter by keyword, status, nationality, issuing/recovery country, room, or active holds. Passport numbers are masked in lists; authorised officers may click **Reveal** on the dossier (audited).

## 5. Retrievals, Temporary Issuances & Handover Acknowledgements

1. Open **Custody and Movement** (or the passport dossier's **Chain of Custody** tab).
2. Select movement type (`Retrieval`, `Temporary Issuance`, `Officer Transfer`, `Formation/Foreign/Diplomatic Transfer`), select the recipient, provide the operational reason, and submit.
3. **Mandatory Recipient Acknowledgement:** Internal transfers remain *Pending Acknowledgement* until the receiving officer signs in and clicks **Acknowledge Receipt** under **Custody and Movement**.
4. When returning a passport to storage, select a vacant physical envelope and record the return reason; the new location is logged while preserving full location history.

## 6. Investigations & Legal / Investigative Holds (Investigating Officer & Commander)

1. Open **Investigation Management** and create a case dossier, linking one or more passports.
2. Document chronological notes and upload encrypted forensic evidence reports.
3. To lock a passport against release, impose an **Investigative Hold** or **Legal Hold** with recorded justification.
4. Only authorised supervisors (e.g. Unit Commander) may **Lift Hold** after clearance, with mandatory written justification.

## 7. Controlled Passport Release & Official Receipt (Release Officer & Commander)

1. Open **Release Management**, select an eligible passport (free of holds), enter claimant details and entitlement basis, and submit.
2. Open the release request and complete **Claimant Identity Verification**, **Entitlement Verification**, and the **Automated Legal/Investigative Hold Check**.
3. An authorised supervisor **other than the initiating officer** (Separation of Duties) reviews and approves the release.
4. Upon approval, the Release Officer retrieves the passport from storage, documents recipient collection acknowledgement, and clicks **Execute Handover, Mark RELEASED & Issue Official Receipt**.
5. Print or download the official numbered **Release Receipt PDF** (`RCT-YYYY-NNNNNN`). The passport status updates to `RELEASED` while its full historical record remains permanently archived.
