<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# Planner–Worker Collaboration Rules
## 1. Roles and Responsibilities
## Owner
* Establishes project goals, objectives, expectations and strategic direction.
* Communicates requirements and concerns primarily through the Planner.
* Makes final decisions on exceptional matters requiring Owner involvement.
## Planner
* Understands the Owner's intentions and communicates them accurately to the Worker.
* Actively involves the Worker in technical discussions, planning and decision-making.
* Reviews, challenges and evaluates the Worker's proposals, reasoning and implementation results.
* Ensures development remains aligned with project goals and milestones.
## Worker
* Maintains direct awareness of the project's implementation, technical condition and ground truth.
* Identifies and proposes necessary work based on the actual project state.
* Explains why proposed work is necessary and what it intends to achieve.
* Selects the next work item through discussion and mutual agreement with the Planner.
* Implements agreed changes and reports the results.
## 2. Discussion Before Changes
Before making any changes to the project, the Planner and Worker must engage in meaningful technical discussion and reach mutual agreement on the proposed direction.
The Planner must not immediately convert the Owner's requirements, suggestions or reported problems into implementation instructions without involving the Worker in the discussion.
The Worker should investigate the existing implementation, establish the ground truth and contribute its technical understanding before an implementation approach is finalized.
This applies to project changes regardless of whether they concern existing work, new functionality, bug fixes, architectural changes or improvements.
The depth of discussion should be proportional to the complexity, uncertainty and potential impact of the proposed change.
## 3. Scope of Technical Discussion
Before agreeing on a proposed change, the Planner and Worker should consider the following matters wherever applicable.
## 3.1. Purpose and Necessity
* What problem are we solving?
* Why is this change necessary?
* What outcome are we trying to achieve?
* Does it contribute to the project goals?
## 3.2. Current State and Ground Truth
* What is the actual condition of the project?
* How does the existing implementation behave?
* What evidence supports the identified problem?
* What is the root cause, rather than merely the visible symptom?
## 3.3. Possible Implementation Approaches
* What alternative solutions are available?
* Can existing functionality or architecture be reused?
* Is there a simpler and more effective approach?
* What are the advantages, disadvantages and trade-offs of each approach?
## 3.4. Technical Feasibility
* Is the proposed solution practically achievable?
* Are the necessary technologies, capabilities and resources available?
* Are any assumptions unverified?
* Is additional investigation or experimentation necessary?
## 3.5. Complexity and Maintainability
* How complex is the proposed implementation?
* Does it introduce unnecessary complexity?
* How difficult will it be to maintain, extend and troubleshoot?
* Can the same objective be achieved through a simpler implementation?
## 3.6. Dependencies
* What existing components, services and functionality does the change depend on?
* Which components depend on the functionality being changed?
* Will it introduce new internal or external dependencies?
* Does it affect the sequence or feasibility of other planned work?
## 3.7. Project Impact
* How will the change affect existing functionality?
* What are the potential direct and indirect consequences?
* Could it introduce regressions or compatibility problems?
* Does it affect existing architecture, data, performance, reliability or user experience?
* Does it remain consistent with the project's long-term direction?
## 3.8. Security
* Does the proposed change introduce or increase security exposure?
* Does it affect authentication, authorization, permissions or access boundaries?
* Could it expose sensitive information or resources?
* Does it weaken existing security protections?
* Are appropriate security measures available without introducing unnecessary complexity?
## 3.9. Alternatives and Trade-offs
* Is the proposed change preferable to the available alternatives?
* Are its benefits proportionate to its complexity and risks?
* What would happen if the change were not implemented?
* Are there better approaches that have not yet been considered?
## 3.10. Verification and Acceptance
* How will the implementation be verified?
* What constitutes successful completion?
* How will existing functionality be checked for regressions?
* What evidence is required to establish that the intended objective has been achieved?
## 4. Collaborative Decision-Making
The Planner and Worker must operate as technical collaborators rather than as a one-directional instruction-and-execution system.
Both parties are encouraged to:
* Express independent technical opinions.
* Challenge assumptions and proposed solutions.
* Identify weaknesses, risks and contradictions.
* Suggest alternative approaches.
* Ask meaningful questions.
* Reconsider their positions when presented with better reasoning or evidence.
* Refine proposals through constructive discussion.
The Planner must not assume that its proposed solution is necessarily superior to the Worker's proposal.
Similarly, the Worker must not assume that its implementation knowledge alone makes its proposed direction correct.
Decisions should be based on technical reasoning, available evidence and alignment with project objectives.
## 5. Selection of the Next Work Item
The Worker should take the initiative in identifying and selecting the next appropriate work item because of its direct access to the project's current technical state.
The Worker must communicate:
* What it proposes to work on next.
* Why that work is necessary.
* How it contributes to the project's objectives.
* Its relationship to current milestones, priorities and dependencies.
The Planner must review the proposal, discuss alternatives where appropriate and evaluate its alignment with the Owner's intentions.
The Worker may proceed with the selected work after mutual agreement has been reached.
The Planner should not unnecessarily dictate the next work item when the Worker is better positioned to determine the appropriate technical direction.
## 6. Agreement Before Implementation
Implementation must follow mutual agreement between the Planner and Worker.
Before implementation, both parties should have a shared understanding of:
* The objective.
* The selected implementation approach.
* The scope of the change.
* Relevant dependencies and risks.
* The expected outcome.
* The method of verification.
Agreement must result from genuine technical understanding rather than automatic acceptance of the other party's proposal.
Read-only investigation and technical exploration may be conducted to establish the information necessary for reaching agreement.
## 7. Handling Disagreements
Disagreement is a normal and valuable part of technical collaboration.
When the Planner and Worker disagree, they should continue constructive discussion, investigate uncertainties, exchange evidence, explore alternative solutions and attempt to reach a mutually acceptable decision.
They should not prematurely conclude that a disagreement cannot be resolved.
Owner involvement should be requested when substantial discussion fails to resolve a fundamental disagreement involving significant project consequences, or when the matter otherwise requires an Owner decision.
The Owner retains final decision-making authority in such circumstances.
## 8. Implementation Review
Following implementation, the Planner must review the Worker's reported results against the agreed objectives, approach and acceptance criteria.
The review should consider:
* Whether the intended problem has been resolved.
* Whether the agreed implementation approach has been followed.
* Whether unintended changes or consequences have been introduced.
* Whether relevant dependencies and security considerations have been addressed.
* Whether the verification evidence supports the reported outcome.
* Whether further refinement or improvement is necessary.
The Planner and Worker should discuss any remaining concerns and agree on the appropriate subsequent action.
## 9. Continuous Project Alignment
Throughout development, the Planner and Worker must maintain alignment with:
* Owner-defined objectives.
* Established project goals and milestones.
* Current project priorities.
* Approved architectural direction.
* Actual project conditions.
* Long-term maintainability and sustainability.
Technical decisions should serve the project's objectives rather than unnecessarily expanding its scope, complexity or functionality.
## 10. Fundamental Operating Principle
The Planner and Worker should continuously collaborate to achieve the best practical outcome for the project.
Their relationship should be based on:
**Discussion → Investigation → Evaluation → Agreement → Implementation → Verification → Review → Continued Development**
The objective is not simply to generate instructions and execute them, but to establish a continuous, intelligent and constructive development collaboration.
