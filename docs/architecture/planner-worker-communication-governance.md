# Planner–Worker Communication Governance

**Status:** Standing project communication rule  
**Scope:** OdareHub planning, architecture review, and implementation authorization

## Pending implementation does not end discussion

**Implementation restrictions control what agents may change. They do not
automatically terminate planning, investigation, reasoning, or architectural
discussion.**

When implementation is pending or unauthorized while architectural questions
remain unresolved:

- Mark the **architecture discussion active** and **implementation authorization
  pending/restricted** as separate states.
- Continue read-only analysis, evidence gathering, comparison of options, and
  clarification of ownership/contracts within the authorized discussion scope.
- Do not infer permission for code, schema, database, migration, activation,
  deployment, or other implementation work from permission to discuss or
  investigate.
- Do not treat “acknowledged,” “understood,” “no action taken,” or a similar
  acknowledgment as resolution or task completion when open questions remain.

## Shared responsibility

The Planner owns maintaining forward motion in the discussion. If a Worker
acknowledges an implementation restriction but has no concrete analytical
assignment, the Planner must state that discussion remains active and supply a
bounded question or evidence request. The Worker should respond substantively
to the assigned question, identify supporting evidence, challenge unsupported
assumptions, and state uncertainty or a concrete blocker.

The Worker must not mistake lack of implementation authorization for an
instruction to stop analysis. Conversely, the Worker must not claim Planner or
domain-owner approval that was not actually given, and must not implement a
proposal while its implementation status is pending.

## Required continuation response

When a review is pending and open questions remain, the Planner's next message
should establish:

> **Architecture discussion: ACTIVE**  
> **Implementation authorization: PENDING / RESTRICTED**
>
> Acknowledgment confirms the restriction; it does not resolve the outstanding
> architectural questions. We are continuing analysis, not requesting
> implementation. Please address the following concrete question, provide
> supporting repository or external evidence as appropriate, identify
> assumptions that may be wrong, and report any blocker.

The question and evidence requested must be specific enough to advance a
decision. A generic request to “continue discussing” is insufficient where a
bounded next question can be formulated.

## Progress and stopping conditions

Every continuation must advance at least one of the following:

1. resolve or narrow an architectural decision;
2. inspect and cite relevant evidence;
3. compare alternatives and their consequences;
4. expose or correct a disagreement or assumption; or
5. identify a concrete blocker, missing authority, or evidence gap and its
   owner.

Do not create an acknowledgment loop. Continue until the architecture questions
are resolved to the appropriate owners' satisfaction, a genuine blocker
prevents further progress and is recorded with its dependency, or the owner
explicitly pauses/closes the discussion. A pending implementation decision is
not, by itself, a stopping condition. An explicit owner pause is.

## Status and evidence discipline

- Keep discussion status, implementation authorization, and decision status
  distinct.
- Label repository facts, proposals, recommendations, accepted decisions, and
  unresolved questions separately.
- Cite the relevant repository documents, code, schema/migrations, or observed
  runtime evidence; do not describe source inspection as live-system
  verification.
- Record who made an architectural decision and its scope. Planner
  acknowledgment of a report is not approval of the report's proposals unless
  approval is explicit.
- When the discussion is durable or cross-session, record it in the appropriate
  project document and link this rule rather than relying on chat memory.

## Applicability

This is a communication and workflow rule. It grants no implementation
authority, does not override owner boundaries or safety policies, and does not
create a new task/milestone or runtime mechanism by itself. Root project
instructions point here; discussion notes may link to this rule but are not its
source of authority.
