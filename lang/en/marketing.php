<?php

// Copy of the public, indexable pages (App\Support\Seo). Keep the three locales in the same shape.
return [
    'app_name' => 'TayonSign by Tayon',

    'nav' => [
        'home' => 'Free e-signature',
        'how' => 'How it works',
        'verify' => 'Verify a document',
        'legal' => 'Is it legally binding?',
        'real_estate' => 'Real estate e-signatures',
        'contracts' => 'Sign contracts online',
        'hr' => 'HR and onboarding',
        'small_business' => 'For small businesses',
        'security' => 'Security and trust',
        'terms' => 'Service Terms',
        'disclosure' => 'E-Sign Disclosure',
    ],

    'meta' => [
        'home' => [
            'title' => 'Free Electronic Signature: Sign PDFs Online | TayonSign by Tayon',
            'description' => 'Sign PDFs online for free. Add signers, fields and signing order, and get a sealed PDF with an audit trail and a verification ID. No account needed.',
        ],
        'how' => [
            'title' => 'How TayonSign Works: Signing, Audit Trail and Sealing',
            'description' => 'How TayonSign records intent, consent, identity checks and every signing step, then seals the PDF with a certificate and a trusted timestamp.',
        ],
        'verify' => [
            'title' => 'Verify a Signed Document: Check Its Verification ID | TayonSign',
            'description' => 'Enter the verification ID printed on a TayonSign document to check who signed it, when, and whether your copy matches the sealed original byte for byte.',
        ],
        'legal' => [
            'title' => 'Are Electronic Signatures Legally Binding? ESIGN and UETA Explained',
            'description' => 'What the US ESIGN Act and UETA require, which documents can usually be signed electronically, which cannot, and what TayonSign does and does not prove.',
        ],
        'real_estate' => [
            'title' => 'Real Estate Electronic Signatures: What You Can E-Sign | TayonSign',
            'description' => 'E-sign purchase agreements, listing agreements, disclosures and addenda for free. Learn when notarization, recording rules or lender requirements need more.',
        ],
        'contracts' => [
            'title' => 'Sign Contracts Online for Free: Freelancers and Agencies',
            'description' => 'Send contracts, proposals, NDAs and statements of work for e-signature. Signing order, reminders, audit trail and a sealed PDF, free with no monthly limit.',
        ],
        'hr' => [
            'title' => 'HR and Onboarding E-Signatures: Offer Letters and Policies',
            'description' => 'Collect signatures on offer letters, policy acknowledgements and onboarding forms. Templates with roles, reminders and a certificate of completion.',
        ],
        'small_business' => [
            'title' => 'Free E-Signature for Small Business: No Monthly Document Limit',
            'description' => 'A free e-signature tool for everyday business documents: quotes, agreements, consent forms and more. Templates, multiple signers and Tayon CRM integration.',
        ],
        'security' => [
            'title' => 'Security and Trust: Encryption, Audit Trail and Sealing | TayonSign',
            'description' => 'How TayonSign protects documents: encryption in transit and at rest, append-only hash-chained audit records, PAdES seals, trusted timestamps and backups.',
        ],
        'terms' => [
            'title' => 'TayonSign Service Terms: What the Service Does and Proves',
            'description' => 'The terms for using TayonSign: what a completed document proves and does not prove, your responsibilities, acceptable use, retention and deletion.',
        ],
        'disclosure' => [
            'title' => 'Electronic Records and Signature Disclosure | TayonSign',
            'description' => 'The disclosure every signer reads before agreeing to use electronic records and signatures: paper copies, withdrawing consent and system requirements.',
        ],
    ],

    'features_list' => [
        'Upload a PDF and send it for signature by email',
        'Signature, initials, date, text, checkbox, name, email, company, dropdown and choice fields',
        'Multiple signers, in a set order or all at once, plus copy recipients',
        'Optional one-time access code by email for each signer',
        'Typed, drawn or uploaded signatures',
        'Automatic reminders and expiry dates',
        'Hash-chained, append-only audit trail of every step',
        'Certificate of Completion appended to the signed PDF',
        'PDF sealed with a document certificate and an RFC 3161 trusted timestamp',
        'Verification ID and public verification page for every completed document',
        'Templates with roles and fields (free account)',
        'Tayon CRM integration: pick contacts and documents, save signed PDFs back',
        'Free, no monthly document quota, no account needed to send or sign',
        'Available in English, Portuguese and Spanish',
    ],

    'lang_offer' => 'This page is also available in English',

    'common' => [
        'try' => 'Upload a PDF',
        'related' => 'Learn more',
        'faq_title' => 'Frequently asked questions',
        'read_legal' => 'What ESIGN and UETA require',
        'verify_cta' => 'Verify a document',
        'tayon_cta' => 'Discover Tayon CRM',
        'disclaimer' => 'Legally recognized electronic signatures for everyday business documents. TayonSign is not a law firm and does not give legal advice; whether a specific document can be signed electronically depends on its type and the applicable law.',
    ],

    'home' => [
        'h1' => 'Free electronic signatures',
        'lead' => 'Legally recognized electronic signatures for everyday business documents. Upload a PDF, add signers and fields, and get back a sealed, verifiable signed copy. No account needed.',
        'how_title' => 'How to sign a PDF online',
        'steps' => [
            ['t' => 'Upload your PDF', 'd' => 'Drop one or more PDFs. They are checked, encrypted and stored privately. Nothing is shared until you send.'],
            ['t' => 'Add signers and fields', 'd' => 'Add the people who sign, in order or all at once, and place signature, initials, date, text, checkbox and choice fields for each one.'],
            ['t' => 'Send and track', 'd' => 'Each signer gets a personal email link (and an optional access code). You see when they open and sign, and reminders go out automatically.'],
            ['t' => 'Download the sealed PDF', 'd' => 'When everyone has signed, the PDF is sealed and time-stamped with a Certificate of Completion. Everyone gets a copy and a verification link.'],
        ],
        'features_title' => 'Everything a signing needs, free',
        'features' => [
            ['i' => 'mdi-account-multiple-outline', 't' => 'Multiple signers, any order', 'd' => 'Sequential or parallel signing, copy recipients, and a clear status for each person.'],
            ['i' => 'mdi-draw', 't' => 'All the fields you need', 'd' => 'Signature, initials, date signed, text, checkbox, name, email, company, dropdown and choice fields.'],
            ['i' => 'mdi-bell-ring-outline', 't' => 'Reminders and expiry', 'd' => 'Automatic, polite reminders until people sign, and an expiry date for every request.'],
            ['i' => 'mdi-timeline-clock-outline', 't' => 'Audit trail', 'd' => 'Every view, consent, signature and download is recorded with time, IP and device, in an append-only, hash-chained log.'],
            ['i' => 'mdi-file-certificate-outline', 't' => 'Certificate of Completion', 'd' => 'A summary of who signed what, when and how, appended to the signed PDF and available on its own.'],
            ['i' => 'mdi-content-save-outline', 't' => 'Templates', 'd' => 'Save documents you send often with roles and fields, then reuse them in seconds (free account).'],
        ],
        'trust_title' => 'Every completed document can be verified',
        'trust_text' => 'Each signed PDF carries a unique verification ID and a link such as sign.tayon.app/verify/7K3M9QX2HT. Anyone with the document can check that it was issued by TayonSign, that it matches the sealed original (SHA-256), when it was signed and that its audit trail is intact. This keeps working long after the signing is over.',
        'legal_title' => 'Built for the US ESIGN Act and UETA',
        'legal_text' => 'Signers see a clear disclosure and agree to sign electronically, show their intent with an explicit Finish step, and receive an accurate copy they can keep. TayonSign records the complete transaction. We do not claim every document is automatically enforceable: some documents, such as those needing notarization, have extra requirements.',
        'tayon_title' => 'Works with Tayon CRM',
        'tayon_text' => 'Tayon customers can pick signers and documents straight from their contacts, and every signed PDF and certificate is saved back to the contact record, with a note, a tag and an automation event.',
        'cta_title' => 'Ready to sign?',
        'cta_text' => 'Upload a PDF and send it in under a minute. Free, with no monthly document limit.',
        'faq' => [
            ['q' => 'Is TayonSign really free?', 'a' => 'Yes. Sending, signing, the audit trail, the certificate and verification are free, with no monthly document quota. Limits exist only to stop spam and automated abuse.'],
            ['q' => 'Do I or my signers need an account?', 'a' => 'No. Signers never need an account. Senders can confirm their email with a one-time code and send right away; a free account adds templates and keeps documents on any device.'],
            ['q' => 'Are electronic signatures legally binding?', 'a' => 'In the US, the ESIGN Act and UETA give electronic signatures and records the same legal effect as paper and ink for most business documents. Some documents, such as wills or documents requiring notarization, have other rules. See our page on ESIGN and UETA.'],
            ['q' => 'How do signers prove who they are?', 'a' => 'Each signer receives a unique link at their email address. For more assurance you can also require a one-time access code sent to that email before they can open the document. Both are recorded in the audit trail.'],
            ['q' => 'How can someone check a signed document later?', 'a' => 'Every completed document has a verification ID and link. The verification page shows who signed and when, and lets anyone check, in their browser, that their copy is identical to the sealed original.'],
            ['q' => 'Who can see my documents?', 'a' => 'Only you and the people you send them to. Files are encrypted at rest, links are personal, and TayonSign staff can only open a document for an abuse investigation or at your request, which is recorded in its audit trail.'],
        ],
    ],

    'pages' => [
        'how' => [
            'h1' => 'How TayonSign works',
            'intro' => 'From upload to a sealed, verifiable PDF: what happens at each step, what is recorded and why.',
            'sections' => [
                ['h' => '1. Your document is checked and encrypted', 'p' => [
                    'When you upload a PDF, we check that it is a valid, unencrypted PDF, rewrite it to a clean form (form fields and annotations are flattened into the page so what signers see cannot change) and compute its SHA-256 fingerprint. The file is then encrypted with its own key and stored privately.',
                ]],
                ['h' => '2. You choose who signs, in what order', 'p' => [
                    'Add signers and copy recipients. In order means each signer is emailed after the previous one signs; all at once emails everyone together. Email addresses are checked for typos and temporary email services before anything is sent.',
                    'For each signer you can require a one-time access code, sent to their email, before they can open the document.',
                ]],
                ['h' => '3. Signers consent, then sign with clear intent', 'p' => [
                    'Before seeing the fields, each signer reads the Electronic Records and Signature Disclosure and agrees to use electronic records and signatures. They can decline or ask the sender for paper instead.',
                    'They adopt a signature (typed, drawn or uploaded), fill in their fields and select Finish, after a confirmation that states they are signing electronically. Each of these steps is recorded with the time, IP address and device.',
                ]],
                ['h' => '4. An append-only, hash-chained audit trail', 'p' => [
                    'Every event (sent, opened, code verified, consent, signature adopted, signed, declined, downloaded) is written to an append-only log. Each entry includes the SHA-256 hash of the previous one, so removing, editing or reordering any entry breaks the chain. The database itself refuses updates and deletions of these records, and a daily digest of all events is kept separately.',
                ]],
                ['h' => '5. The completed PDF is sealed and time-stamped', 'p' => [
                    'When the last signer finishes, the field values are stamped onto the pages, a footer with the verification ID is added to every page and the Certificate of Completion is appended. The PDF is then sealed with the TayonSign document-sealing certificate (PAdES) and an RFC 3161 timestamp from an independent time-stamping authority. Any later change to the file is detectable.',
                ]],
                ['h' => '6. Copies, verification and retention', 'p' => [
                    'Everyone receives a secure, expiring download link. The verification page stays available permanently, even if the files are later deleted by their owner: we keep the record of hashes and the audit trail so copies can always be checked.',
                ]],
            ],
            'faq' => [
                ['q' => 'What is in the Certificate of Completion?', 'a' => 'The document name and hashes, the verification ID, the sender, each signer’s email, identity check, consent time, signing time, IP address and signature, and the full event history.'],
                ['q' => 'Why does my PDF reader say the signature is from an unknown authority?', 'a' => 'The seal is made with TayonSign’s own document-sealing certificate. The signature is valid and shows the document was not changed; readers show the issuer as unknown until you trust our certificate, which you can download from the Security page.'],
                ['q' => 'Can a signer change the document?', 'a' => 'No. Signers can only fill in the fields assigned to them. The document they see is fixed and its fingerprint is recorded when they open and when they sign.'],
            ],
        ],

        'verify' => [
            'h1' => 'Verify a signed document',
            'intro' => 'Every document completed with TayonSign has a 10-character verification ID, printed in the footer of each page and on its Certificate of Completion. Enter it to see the signature record and check your copy.',
            'label' => 'Verification ID',
            'button' => 'Verify',
            'hint' => 'Example: 7K3M9QX2HT. Letters and numbers, no spaces needed. Or scan the QR code on the certificate.',
            'sections' => [
                ['h' => 'What you can check', 'list' => [
                    'Whether the document was issued by TayonSign.',
                    'Whether your file matches the completed document, byte for byte (SHA-256). The check runs in your browser; your file is never uploaded.',
                    'Who signed (names and masked emails) and when.',
                    'Whether the signature record and its hash-chained audit trail are intact.',
                    'Whether the Certificate of Completion you have is authentic.',
                ]],
                ['h' => 'What a match means, and what it does not', 'p' => [
                    'A match means your file is exactly the sealed document TayonSign produced when the last signer finished, and that its record has not been altered. It does not, by itself, prove a person’s legal identity beyond control of their email address, or that the document is enforceable for its purpose.',
                ]],
            ],
            'faq' => [
                ['q' => 'My file does not match. Is it fake?', 'a' => 'Not necessarily, but it is not the original signed file. Any change, including re-saving, printing to PDF or adding comments, changes the fingerprint. Ask the sender or a signer for the PDF they received from TayonSign.'],
                ['q' => 'Can I verify a document whose files were deleted?', 'a' => 'Yes. When an owner deletes a document we keep the record of hashes and the audit trail, so copies can still be checked against it.'],
            ],
        ],

        'legal' => [
            'h1' => 'Are electronic signatures legally binding?',
            'intro' => 'In the United States, yes for most everyday business documents, under the federal ESIGN Act and the Uniform Electronic Transactions Act (UETA). Here is what these laws require, how TayonSign meets those requirements, and where the limits are.',
            'updated' => 'This page is general information, not legal advice. Last reviewed November 2026.',
            'sections' => [
                ['h' => 'The two laws', 'p' => [
                    'The Electronic Signatures in Global and National Commerce Act (ESIGN, 15 U.S.C. § 7001 and following) says that a signature, contract or record may not be denied legal effect just because it is electronic. UETA, adopted by nearly every state (New York has its own similar law), says the same at state level and sets rules for when electronic records satisfy writing requirements.',
                ]],
                ['h' => 'What the laws require, and how TayonSign supports it', 'list' => [
                    'Intent to sign: signers adopt a signature and select Finish after a confirmation that says they are signing electronically.',
                    'Agreement to do business electronically: before signing, each signer agrees to use electronic records and signatures, and can decline.',
                    'Disclosure and consent (for consumers): signers read a disclosure covering paper copies, withdrawing consent and system requirements; the version they saw is recorded.',
                    'Association of the signature with the record: signatures are placed on the document, and the sealed PDF ties them to its exact content.',
                    'Retention and accurate reproduction: everyone gets a copy; the sealed PDF and certificate can be downloaded, exported and verified later.',
                    'Evidence of the transaction: an append-only, hash-chained audit trail and a Certificate of Completion record every step.',
                ]],
                ['h' => 'Documents that usually can be signed electronically', 'list' => [
                    'Sales, service, consulting and freelance contracts, statements of work and NDAs.',
                    'Offer letters, policy acknowledgements and most onboarding forms.',
                    'Purchase orders, quotes, invoices approvals and vendor agreements.',
                    'Many real estate documents, such as purchase agreements, listing agreements, leases, disclosures and addenda.',
                    'Consent, permission and waiver forms.',
                ]],
                ['h' => 'Documents with different rules', 'p' => [
                    'ESIGN and UETA do not cover everything. Common exceptions include wills, codicils and testamentary trusts; adoption, divorce and other family-law matters; court orders and official court documents; certain notices such as utility shut-off, foreclosure, eviction or health and life insurance cancellation; product recall notices; and documents required to accompany hazardous materials. Documents that must be notarized need a notarization process, and some government agencies and recording offices set their own requirements.',
                ]],
                ['h' => 'What TayonSign proves, and what it does not', 'p' => [
                    'TayonSign proves that the person who controlled each signer’s email address (and, if required, entered the one-time code sent to it) agreed to sign electronically and signed the exact document recorded, at the recorded time, and that the document has not changed since.',
                    'It does not verify government-issued identity, give legal advice, notarize documents, or guarantee that a particular document is enforceable. That depends on the document, the parties and the applicable law. When in doubt, ask a lawyer.',
                ]],
            ],
            'faq' => [
                ['q' => 'Is a typed signature as valid as a drawn one?', 'a' => 'Under ESIGN and UETA, what matters is the intent to sign and its association with the record, not how the mark looks. Typed, drawn and uploaded signatures are all recorded the same way.'],
                ['q' => 'Do electronic signatures work outside the US?', 'a' => 'Many countries recognize electronic signatures (for example under eIDAS in the EU or MP 2.200-2 in Brazil), but rules and levels differ. TayonSign provides simple electronic signatures with a strong audit trail; check local requirements for your document.'],
                ['q' => 'Can I use TayonSign for consumer contracts?', 'a' => 'Yes. When records go to consumers, ESIGN requires a disclosure and affirmative consent before electronic delivery. TayonSign shows its disclosure to every signer and records their consent. You remain responsible for any additional disclosures your industry requires.'],
            ],
        ],

        'real_estate' => [
            'h1' => 'Electronic signatures for real estate',
            'intro' => 'Get purchase agreements, listing agreements, disclosures and addenda signed by buyers, sellers and agents from any device, for free, with signing order, reminders and a sealed, verifiable PDF.',
            'steps_title' => 'Sign a real estate document online',
            'steps' => [
                ['t' => 'Upload the agreement', 'd' => 'Upload the purchase agreement, addendum or disclosure as PDF, straight from your forms software or your Tayon CRM.'],
                ['t' => 'Add buyers, sellers and agents', 'd' => 'Set the order, for example buyers first, then sellers, then the listing agent, and add copy recipients such as the transaction coordinator.'],
                ['t' => 'Place initials on every page', 'd' => 'Add initials, signatures, dates and checkboxes where each party needs them. Save it as a template to reuse on the next deal.'],
                ['t' => 'Close the loop', 'd' => 'Everyone gets the sealed PDF and Certificate of Completion, and anyone can verify it later with its verification ID.'],
            ],
            'body_title' => 'Faster transactions, fewer trips',
            'body' => [
                'Real estate runs on paperwork with tight deadlines. TayonSign lets every party review and sign from their phone, records exactly when each person opened and signed, and reminds those who have not signed yet, so offers and counteroffers keep moving.',
                'Because every completed document carries a verification ID and a SHA-256 fingerprint, brokers, coordinators and attorneys can confirm they are looking at the final signed version and not an earlier draft.',
            ],
            'notes_title' => 'Know where e-signatures stop',
            'notes' => [
                'Standard purchase agreements and many transaction documents (listing agreements, leases, disclosures, addenda) can generally be signed electronically.',
                'Documents that require notarization, such as many deeds and some affidavits, need an appropriate notarization process (for example in person or a state-authorized remote online notarization). A simple electronic signature is not a notarization.',
                'Some county recording offices and specific transaction types have additional requirements for the documents they accept.',
                'A simple electronic signature is not necessarily sufficient for every mortgage, deed or closing document. Lenders, title companies and closing agents may require their own platforms or wet ink.',
                'Check your brokerage’s policies, your state’s rules and the requirements of the lender and title company for each transaction.',
            ],
            'faq' => [
                ['q' => 'Can buyers and sellers sign on a phone?', 'a' => 'Yes. The signing page works on any modern phone, tablet or computer, with no app and no account.'],
                ['q' => 'Can I require initials on every page?', 'a' => 'Yes. Place an initials field on each page for each party; signers adopt their initials once and apply them with a tap.'],
                ['q' => 'Can TayonSign notarize a deed?', 'a' => 'No. TayonSign provides electronic signatures, not notarization. Documents that must be notarized need a notary, in person or through a state-authorized remote online notarization service.'],
            ],
        ],

        'contracts' => [
            'h1' => 'Sign contracts online for free',
            'intro' => 'Send contracts, proposals, NDAs and statements of work for e-signature in a minute. Your client signs from any device, and you both get a sealed PDF with a full audit trail.',
            'steps_title' => 'Send a contract for signature',
            'steps' => [
                ['t' => 'Upload the contract', 'd' => 'Export your contract or proposal as PDF and drop it here.'],
                ['t' => 'Add your client and yourself', 'd' => 'Add the client, choose “I am signing too” to countersign, and set who signs first.'],
                ['t' => 'Place fields', 'd' => 'Add signature, date, name and company fields, plus text fields for anything the client fills in.'],
                ['t' => 'Get paid sooner', 'd' => 'Reminders go out automatically, and the signed PDF reaches everyone as soon as the last signature is in.'],
            ],
            'body_title' => 'Professional without the price tag',
            'body' => [
                'Freelancers and small agencies should not need a monthly subscription to get a contract signed. TayonSign gives you signing order, reminders, an audit trail and a Certificate of Completion for free, with no monthly document limit.',
                'Save your standard contract as a template with roles such as Client and Agency, and every new deal takes seconds.',
            ],
            'faq' => [
                ['q' => 'Can I countersign the contract?', 'a' => 'Yes. Add yourself as a signer, before or after the client, and place your own fields.'],
                ['q' => 'Can the client sign without an account?', 'a' => 'Yes. Signers never need an account; they open the link in their email.'],
            ],
        ],

        'hr' => [
            'h1' => 'E-signatures for HR and onboarding',
            'intro' => 'Offer letters, policy acknowledgements, handbooks and onboarding forms, signed from any device and filed with a complete audit trail.',
            'steps_title' => 'Onboard a new hire',
            'steps' => [
                ['t' => 'Use a template', 'd' => 'Save the offer letter or policy with roles such as Employee and HR Manager.'],
                ['t' => 'Fill in the people', 'd' => 'Enter the new hire and the approver; set the employee to sign first.'],
                ['t' => 'Add an access code', 'd' => 'Optionally require a one-time code sent to the employee’s email before they open the document.'],
                ['t' => 'Keep the record', 'd' => 'The sealed PDF and certificate are ready to file, and can be exported at any time.'],
            ],
            'body_title' => 'Consistent, traceable acknowledgements',
            'body' => [
                'When a policy changes, you need to know who acknowledged it and when. TayonSign records each view, consent and signature with time and device, and the Certificate of Completion summarizes it in one page.',
                'Some employment documents, such as certain government forms, may have their own signature rules. Check the requirements for each form.',
            ],
            'faq' => [
                ['q' => 'Can employees sign on their phone?', 'a' => 'Yes. The signing page works on phones, tablets and computers.'],
                ['q' => 'Can I export all signed documents?', 'a' => 'Yes. With a free account you can export every document, certificate and audit trail in one ZIP file.'],
            ],
        ],

        'small_business' => [
            'h1' => 'Free e-signatures for small businesses',
            'intro' => 'Quotes, service agreements, consent forms, vendor contracts: get everyday business documents signed for free, with no monthly document limit.',
            'steps_title' => 'Get a document signed',
            'steps' => [
                ['t' => 'Upload', 'd' => 'Drop the PDF you would normally print and sign.'],
                ['t' => 'Add signers', 'd' => 'Add customers, partners or vendors, from scratch or from Tayon CRM.'],
                ['t' => 'Send', 'd' => 'Each signer gets a personal link; reminders follow up for you.'],
                ['t' => 'Done', 'd' => 'Everyone gets the sealed PDF; you can find and verify it at any time.'],
            ],
            'body_title' => 'Free, without the usual catch',
            'body' => [
                'There is no monthly document quota and no feature held back behind a plan. Limits only exist to stop spam and automated abuse, so ordinary business use is never blocked.',
                'TayonSign is made by Tayon, the all-in-one CRM for small businesses. If you use Tayon, signed documents are saved to your contacts automatically.',
            ],
            'faq' => [
                ['q' => 'What is the catch?', 'a' => 'There is none for signing. TayonSign introduces small businesses to Tayon, our CRM, which is a paid product. You never need Tayon to use TayonSign.'],
                ['q' => 'Is there a limit on documents?', 'a' => 'No monthly quota. Rate limits apply only to bursts that look like spam or automated abuse.'],
            ],
        ],

        'security' => [
            'h1' => 'Security and trust',
            'intro' => 'How TayonSign protects your documents and makes every completed signature verifiable.',
            'sections' => [
                ['h' => 'Encryption', 'p' => [
                    'All traffic uses HTTPS (TLS). Every stored file (documents, signatures, completed PDFs and certificates) is encrypted at rest with its own random key (XChaCha20-Poly1305), and those keys are encrypted with a master key kept separate from the application and the database.',
                ]],
                ['h' => 'Strict access', 'p' => [
                    'Documents are visible only to their owner and to the people they were sent to. Signing links are personal and stored only as hashes; download links expire. TayonSign staff see metadata only: opening a document requires a recorded reason, used only for abuse investigations or at the owner’s request, and it appears in that document’s audit trail.',
                ]],
                ['h' => 'Audit integrity', 'p' => [
                    'Audit records are append-only: the database rejects any update or deletion, and each record includes the SHA-256 hash of the previous one, so tampering breaks the chain and is detected on the verification page. A daily digest of all events is stored separately and included in backups.',
                ]],
                ['h' => 'Sealing and trusted time', 'p' => [
                    'Completed PDFs are sealed with the TayonSign document-sealing certificate (PAdES) and an RFC 3161 timestamp from an independent time-stamping authority, so the signing time does not depend on our servers’ clocks alone. PDF readers show the seal in their signature panel; to see TayonSign as a trusted issuer, add our CA certificate to your reader.',
                ]],
                ['h' => 'Your documents are yours', 'p' => [
                    'You can download any document at any time and export everything in one ZIP. Deleting is always your choice, announced to everyone involved, and the record of hashes and the audit trail is kept so copies remain verifiable.',
                ]],
                ['h' => 'Reliability and backups', 'p' => [
                    'Databases, encrypted files and keys are backed up every night to a separate, encrypted off-site location, with regular automated restore tests and a documented recovery procedure. Unused drafts and cancelled requests are only removed after an email notice; completed documents are never deleted automatically.',
                ]],
                ['h' => 'Abuse protection', 'p' => [
                    'Senders confirm their email, bot checks protect sign-up and sending (never signing), addresses are checked for typos and temporary email services, and unusual bursts of new recipients or phishing-like messages are held for a human review. Every email includes a link to report abuse.',
                ]],
            ],
            'faq' => [
                ['q' => 'Do you use my documents for anything else?', 'a' => 'No. Documents are used only to provide the signing service. They are not read, analyzed or used to train anything.'],
                ['q' => 'Where is data stored?', 'a' => 'On servers operated for Tayon, with encrypted backups kept off-site with a different provider.'],
            ],
        ],

        'terms' => [
            'h1' => 'TayonSign Service Terms',
            'intro' => 'These terms apply to TayonSign together with the Tayon Terms of Use and Privacy Policy. In case of conflict about TayonSign, these terms prevail.',
            'updated' => 'Last updated: November 20, 2026.',
            'sections' => [
                ['h' => 'The service', 'p' => [
                    'TayonSign lets you send PDF documents for electronic signature, sign documents sent to you, and verify completed documents. It is provided free of charge, as is, without a service-level commitment. We may change or discontinue features with notice; we will never delete completed documents without notice.',
                ]],
                ['h' => 'What a completed document proves', 'list' => [
                    'That each signer’s email address received a unique signing link and, where required, a one-time code that was entered correctly.',
                    'That the person using that link agreed to use electronic records and signatures, saw the recorded version of the disclosure, and signed with an explicit Finish step.',
                    'That the signed PDF and its certificate have not changed since they were sealed, and when the events happened, according to our records and an independent timestamp.',
                ]],
                ['h' => 'What it does not prove', 'list' => [
                    'The legal identity of a signer beyond control of the email address (no ID document check).',
                    'That a document is valid, enforceable or suitable for its purpose, or that it meets requirements for notarization, witnessing, recording or a specific industry.',
                    'The truth of the document’s content. TayonSign is not a party to your agreements and does not give legal advice.',
                ]],
                ['h' => 'Your responsibilities', 'list' => [
                    'Send only documents you have the right to send, to people who expect them.',
                    'Choose a suitable identity check (for example the access code) and decide whether an electronic signature is appropriate for each document.',
                    'Provide any additional disclosures your industry or the law requires, and keep your own copies.',
                ]],
                ['h' => 'Acceptable use', 'p' => [
                    'Do not use TayonSign for spam, phishing, fraud, harassment, illegal content or to impersonate others. We may hold, cancel or block envelopes and accounts that appear abusive, and we cooperate with lawful requests. Automated checks may pause a document for human review before it is emailed.',
                ]],
                ['h' => 'Retention, deletion and export', 'p' => [
                    'Completed documents are kept until you delete them. When you delete a completed document, everyone involved is emailed and can download a copy for 7 days before the files are deleted. Drafts unused for 30 days and declined, cancelled or expired requests after 90 days are deleted after an email notice. In every case we keep a record of the envelope, its hashes and audit trail so copies can still be verified. You can export your documents at any time.',
                ]],
                ['h' => 'Liability', 'p' => [
                    'To the extent permitted by law, Tayon is not liable for indirect or consequential damages, or for the validity or enforceability of any document signed through TayonSign. The limitations in the Tayon Terms of Use apply.',
                ]],
                ['h' => 'Contact', 'p' => [
                    'Questions about these terms or a document: support@tayon.ai. To report abuse, use the link in any TayonSign email.',
                ]],
            ],
        ],

        'disclosure' => [
            'h1' => 'Electronic Records and Signature Disclosure',
            'intro' => 'Every signer reads this disclosure and agrees to it before signing. The exact version each signer agreed to is recorded in the audit trail.',
            'sections' => [],
        ],
    ],

    'llms' => [
        'summary' => 'TayonSign by Tayon is a free web tool for electronic signatures on PDF documents. Senders upload a PDF, add signers and fields, and send it by email; signers sign in the browser without an account. Completed PDFs are sealed (PAdES) with a trusted timestamp, include a Certificate of Completion and a hash-chained audit trail, and can be verified by anyone at sign.tayon.app/verify/<ID>. Designed for the US ESIGN Act and UETA; it does not notarize or give legal advice.',
    ],
];
